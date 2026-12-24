<?php

namespace App\Modules\Wallet\Services;

use App\Models\User;
use App\Modules\Audit\Services\AdminAuditService;
use App\Modules\Subscription\Models\SubscriptionHistory;
use App\Modules\Subscription\Models\SubscriptionPayment;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Modules\Subscription\Models\UserSubscription;
use App\Modules\Subscription\Services\SubscriptionEngineService;
use App\Modules\Wallet\Models\PaymentMethod;
use App\Modules\Wallet\Models\WalletDeposit;
use App\Modules\Wallet\Models\WalletTransaction;
use App\Modules\Wallet\Models\WalletWithdrawal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class WalletFinanceService
{
    public function __construct(
        private readonly SubscriptionEngineService $subscriptionEngine,
        private readonly AdminAuditService $auditService
    ) {}

    /**
     * Customer submits a wallet deposit (Add Money) request with TrxID & Screenshot.
     * Goes to Admin Panel as 'pending'.
     */
    public function requestDeposit(
        User $user,
        PaymentMethod $method,
        float $amount,
        string $senderNumber,
        string $transactionId,
        ?string $proofPath = null
    ): WalletDeposit {
        if (! $method->is_active || ! $method->supports_deposit) {
            throw new RuntimeException('Selected payment method is currently unavailable for deposits.');
        }

        if ($amount <= 0) {
            throw new RuntimeException('Deposit amount must be greater than zero.');
        }

        $currency = strtoupper($method->currency ?: 'BDT');
        $rate = 1.0;
        $bdtAmount = round($amount, 2);

        if ($currency === 'USDT') {
            $rate = \App\Models\SiteSetting::current()->usdt_rate;
            $bdtAmount = round($amount * $rate, 2);
        }

        $deposit = WalletDeposit::create([
            'deposit_code' => 'DEP-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
            'user_id' => $user->id,
            'payment_method_id' => $method->id,
            'payment_method_name' => $method->name,
            'amount' => $bdtAmount,
            'currency' => $currency,
            'input_amount' => round($amount, 4),
            'exchange_rate' => $rate,
            'sender_number' => $senderNumber,
            'transaction_id' => $transactionId,
            'payment_proof' => $proofPath,
            'status' => 'pending',
        ]);

        dispatch(function () use ($deposit, $user) {
            \App\Services\TelegramNotifier::notifyDeposit($deposit, $user);
        })->afterResponse();

        return $deposit;
    }

    /**
     * Admin approves a pending deposit -> credits customer's wallet balance.
     */
    public function approveDeposit(WalletDeposit $deposit, User $admin, ?string $notes = null): WalletDeposit
    {
        return DB::transaction(function () use ($deposit, $admin, $notes) {
            $locked = WalletDeposit::where('id', $deposit->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                throw new RuntimeException('Only pending deposits can be approved.');
            }

            $lockedUser = User::where('id', $locked->user_id)->lockForUpdate()->firstOrFail();
            $before = (float) $lockedUser->wallet_balance;
            $amount = (float) $locked->amount;
            $after = round($before + $amount, 2);

            WalletTransaction::create([
                'user_id' => $lockedUser->id,
                'idempotency_key' => 'wallet_deposit:'.$locked->id,
                'reference_type' => 'wallet_deposit',
                'reference_id' => $locked->id,
                'type' => 'deposit',
                'direction' => 'credit',
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'status' => 'completed',
                'description' => "Wallet deposit approved ({$locked->deposit_code}) via {$locked->payment_method_name} (TrxID: {$locked->transaction_id})",
            ]);

            $lockedUser->wallet_balance = $after;
            $lockedUser->save();

            $locked->update([
                'status' => 'approved',
                'admin_notes' => $notes,
                'reviewed_at' => now(),
                'reviewed_by' => $admin->id,
            ]);

            $this->subscriptionEngine->notify(
                $lockedUser->id,
                null,
                'deposit_approved',
                'Wallet Deposit Approved!',
                "Your deposit {$locked->deposit_code} of ৳{$amount} via {$locked->payment_method_name} has been added to your wallet. You can now buy a subscription package!"
            );

            $this->auditService->log(
                'wallet',
                'approve_deposit',
                "Approved deposit {$locked->deposit_code} ({$amount} BDT) for user #{$lockedUser->id}",
                $locked,
                ['status' => 'pending', 'wallet_balance' => $before],
                ['status' => 'approved', 'wallet_balance' => $after],
                $admin->id
            );

            return $locked->fresh();
        });
    }

    public function rejectDeposit(WalletDeposit $deposit, User $admin, string $reason): WalletDeposit
    {
        return DB::transaction(function () use ($deposit, $admin, $reason) {
            $locked = WalletDeposit::where('id', $deposit->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                throw new RuntimeException('Only pending deposits can be rejected.');
            }

            $locked->update([
                'status' => 'rejected',
                'admin_notes' => $reason,
                'reviewed_at' => now(),
                'reviewed_by' => $admin->id,
            ]);

            $this->subscriptionEngine->notify(
                $locked->user_id,
                null,
                'deposit_rejected',
                'Wallet Deposit Rejected',
                "Your deposit {$locked->deposit_code} was rejected. Reason: {$reason}"
            );

            return $locked->fresh();
        });
    }

    /**
     * Customer buys a Subscription Package directly using their Wallet Balance!
     * Deducts from wallet and activates subscription immediately.
     */
    public function purchasePlanWithWallet(User $user, SubscriptionPlan $plan): UserSubscription
    {
        if ($plan->status !== 'active') {
            throw new RuntimeException('This subscription package is not active.');
        }

        if ($this->subscriptionEngine->hasActivePlan($user, (int) $plan->id)) {
            throw new RuntimeException("এই প্যাকেজটি ({$plan->name}) অলরেডি কেনা হয়েছে! অনুগ্রহ করে নতুন কোনো প্যাকেজ কিনুন। (Package '{$plan->name}' is already purchased and active.)");
        }

        $price = (float) $plan->price_bdt;

        return DB::transaction(function () use ($user, $plan, $price) {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();
            $before = (float) $lockedUser->wallet_balance;

            if ($before < $price) {
                throw new RuntimeException("Insufficient wallet balance. Required: ৳{$price}, Available: ৳{$before}. Please deposit money first.");
            }

            $after = round($before - $price, 2);

            // Multiple simultaneous subscriptions supported: keep other active packages running!

            $now = now();
            $expiration = $plan->calculateExpirationFrom($now);

            $subscription = UserSubscription::create([
                'subscription_code' => 'SUB-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
                'user_id' => $lockedUser->id,
                'subscription_plan_id' => $plan->id,
                'purchase_amount' => $price,
                'activation_date' => $now,
                'expiration_date' => $expiration,
                'status' => 'active',
                'is_free_grant' => false,
                'notes' => 'Purchased directly using Wallet Balance',
            ]);

            $payment = SubscriptionPayment::create([
                'user_subscription_id' => $subscription->id,
                'user_id' => $lockedUser->id,
                'subscription_plan_id' => $plan->id,
                'amount' => $price,
                'payment_method' => 'wallet',
                'transaction_id' => 'WALLET-'.strtoupper(Str::random(10)),
                'sender_number' => $lockedUser->phone ?? $lockedUser->email,
                'status' => 'verified',
                'verified_at' => $now,
            ]);

            if ($price > 0) {
                WalletTransaction::create([
                    'user_id' => $lockedUser->id,
                    'idempotency_key' => 'sub_wallet_purchase:'.$subscription->id,
                    'reference_type' => 'user_subscription',
                    'reference_id' => $subscription->id,
                    'type' => 'subscription_purchase',
                    'direction' => 'debit',
                    'amount' => $price,
                    'balance_before' => $before,
                    'balance_after' => $after,
                    'status' => 'completed',
                    'description' => "Purchased subscription package '{$plan->name}' ({$subscription->subscription_code}) from Wallet",
                ]);

                $lockedUser->wallet_balance = $after;
                $lockedUser->save();
            }

            SubscriptionHistory::create([
                'user_subscription_id' => $subscription->id,
                'user_id' => $lockedUser->id,
                'subscription_plan_id' => $plan->id,
                'action' => 'activated',
                'new_expiration_date' => $expiration,
                'notes' => 'Activated instantly via Wallet Balance purchase',
            ]);

            $this->subscriptionEngine->notify(
                $lockedUser->id,
                $subscription->id,
                'subscription_activated',
                'Subscription Package Activated!',
                "Your '{$plan->name}' package ({$subscription->subscription_code}) is now active until {$expiration->format('d M Y')}!"
            );

            // Trigger Multi-Level Referral Commission Generation on verified wallet purchase
            app(\App\Modules\Referral\Services\ReferralCommissionService::class)
                ->generateForSubscriptionPayment($payment);

            return $subscription->load('plan');
        });
    }

    /**
     * Customer requests a withdrawal with Admin-configured withdrawal commission %.
     * Requires an active subscription package & minimum withdrawal eligibility.
     */
    public function requestWithdrawal(
        User $user,
        PaymentMethod $method,
        float $requestedAmount,
        string $accountNumber
    ): WalletWithdrawal {
        if (! $method->is_active || ! $method->supports_withdrawal) {
            throw new RuntimeException('Selected payment method is not available for withdrawals.');
        }

        $activeSub = $this->subscriptionEngine->getActiveValidSubscription($user);
        if (! $activeSub) {
            throw new RuntimeException('Withdrawal is locked. You must purchase and activate a subscription package before withdrawing.');
        }

        $currency = strtoupper($method->currency ?: 'BDT');
        $rate = 1.0;
        $inputAmount = round($requestedAmount, 4);
        $bdtRequestedAmount = round($requestedAmount, 2);

        if ($currency === 'USDT') {
            $rate = \App\Models\SiteSetting::current()->usdt_rate;
            $bdtRequestedAmount = round($requestedAmount * $rate, 2);
        }

        $planMin = (float) $activeSub->plan->min_withdrawal_eligibility;
        $methodMin = $method->min_withdrawal_amount !== null ? (float) $method->min_withdrawal_amount : 0.0;
        $minWithdrawal = max($planMin, $methodMin);
        if ($bdtRequestedAmount < $minWithdrawal) {
            $minDisplay = $currency === 'USDT'
                ? '$'.number_format($minWithdrawal / $rate, 2).' USDT'
                : '৳'.number_format($minWithdrawal, 2);
            throw new RuntimeException("Minimum withdrawal amount is {$minDisplay}.");
        }

        if ($method->max_withdrawal_amount !== null && (float) $method->max_withdrawal_amount > 0 && $bdtRequestedAmount > (float) $method->max_withdrawal_amount) {
            $maxVal = (float) $method->max_withdrawal_amount;
            $maxDisplay = $currency === 'USDT'
                ? '$'.number_format($maxVal / $rate, 2).' USDT'
                : '৳'.number_format($maxVal, 2);
            throw new RuntimeException("Maximum withdrawal amount for {$method->name} is {$maxDisplay}.");
        }

        $commissionPct = (float) $method->withdrawal_commission_percent;
        $commissionAmount = round($bdtRequestedAmount * $commissionPct / 100, 2);
        $netPayable = round($bdtRequestedAmount - $commissionAmount, 2);

        if ($netPayable <= 0) {
            throw new RuntimeException('Net payable amount after commission must be greater than zero.');
        }

        return DB::transaction(function () use ($user, $method, $bdtRequestedAmount, $currency, $inputAmount, $rate, $accountNumber, $commissionPct, $commissionAmount, $netPayable) {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();
            $walletBalance = (float) $lockedUser->wallet_balance;

            // Hold-based withdrawal: balance is NOT deducted until Admin approves,
            // but pending withdrawals reserve (hold) balance so user cannot double-withdraw.
            $pendingHeld = (float) WalletWithdrawal::where('user_id', $lockedUser->id)
                ->where('status', 'pending')
                ->sum('requested_amount');
            $availableForWithdraw = round($walletBalance - $pendingHeld, 2);

            if ($availableForWithdraw < $bdtRequestedAmount) {
                $availDisplay = $currency === 'USDT'
                    ? '$'.number_format(max(0, $availableForWithdraw) / $rate, 2).' USDT'
                    : '৳'.number_format(max(0, $availableForWithdraw), 2);
                throw new RuntimeException("Insufficient available balance (after pending withdrawal holds). Available: {$availDisplay}.");
            }

            $withdrawal = WalletWithdrawal::create([
                'withdrawal_code' => 'WDR-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
                'user_id' => $lockedUser->id,
                'payment_method_id' => $method->id,
                'payment_method_name' => $method->name,
                'account_number' => $accountNumber,
                'requested_amount' => $bdtRequestedAmount,
                'currency' => $currency,
                'input_amount' => $inputAmount,
                'exchange_rate' => $rate,
                'commission_percent' => $commissionPct,
                'commission_amount' => $commissionAmount,
                'net_payable_amount' => $netPayable,
                'status' => 'pending',
            ]);

            dispatch(function () use ($withdrawal, $lockedUser) {
                \App\Services\TelegramNotifier::notifyWithdrawal($withdrawal, $lockedUser);
            })->afterResponse();

            return $withdrawal;
        });
    }

    public function approveWithdrawal(WalletWithdrawal $withdrawal, User $admin, ?string $notes = null): WalletWithdrawal
    {
        return DB::transaction(function () use ($withdrawal, $admin, $notes) {
            $locked = WalletWithdrawal::where('id', $withdrawal->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                throw new RuntimeException('Only pending withdrawals can be approved.');
            }

            // Deduct user's wallet balance NOW upon Admin approval (idempotent for any legacy pre-hold requests)
            $alreadyDebited = WalletTransaction::where('idempotency_key', 'wallet_withdrawal:'.$locked->id)->exists();
            if (! $alreadyDebited) {
                $lockedUser = User::where('id', $locked->user_id)->lockForUpdate()->firstOrFail();
                $before = (float) $lockedUser->wallet_balance;
                $amount = (float) $locked->requested_amount;

                if ($before < $amount) {
                    throw new RuntimeException("User wallet balance (৳{$before}) is now lower than withdrawal amount (৳{$amount}).");
                }

                $after = round($before - $amount, 2);

                WalletTransaction::create([
                    'user_id' => $lockedUser->id,
                    'idempotency_key' => 'wallet_withdrawal:'.$locked->id,
                    'reference_type' => 'wallet_withdrawal',
                    'reference_id' => $locked->id,
                    'type' => 'withdrawal',
                    'direction' => 'debit',
                    'amount' => $amount,
                    'balance_before' => $before,
                    'balance_after' => $after,
                    'status' => 'completed',
                    'description' => "Withdrawal approved ({$locked->withdrawal_code}) via {$locked->payment_method_name} — Commission: {$locked->commission_percent}% (৳{$locked->commission_amount}), Net: ৳{$locked->net_payable_amount}",
                ]);

                $lockedUser->wallet_balance = $after;
                $lockedUser->save();
            }

            $locked->update([
                'status' => 'approved',
                'admin_notes' => $notes,
                'reviewed_at' => now(),
                'reviewed_by' => $admin->id,
            ]);

            $this->subscriptionEngine->notify(
                $locked->user_id,
                null,
                'withdrawal_approved',
                'Withdrawal Paid & Approved!',
                "Your withdrawal {$locked->withdrawal_code} (Net ৳{$locked->net_payable_amount} after {$locked->commission_percent}% commission) has been approved and deducted from your wallet."
            );

            return $locked->fresh();
        });
    }

    public function rejectWithdrawal(WalletWithdrawal $withdrawal, User $admin, string $reason): WalletWithdrawal
    {
        return DB::transaction(function () use ($withdrawal, $admin, $reason) {
            $locked = WalletWithdrawal::where('id', $withdrawal->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                throw new RuntimeException('Only pending withdrawals can be rejected.');
            }

            $lockedUser = User::where('id', $locked->user_id)->lockForUpdate()->firstOrFail();

            // Only refund if this was a legacy withdrawal that had already deducted balance on request
            $wasDebited = WalletTransaction::where('idempotency_key', 'wallet_withdrawal:'.$locked->id)->exists();
            if ($wasDebited) {
                $before = (float) $lockedUser->wallet_balance;
                $refund = (float) $locked->requested_amount;
                $after = round($before + $refund, 2);

                WalletTransaction::create([
                    'user_id' => $lockedUser->id,
                    'idempotency_key' => 'wallet_withdrawal_refund:'.$locked->id,
                    'reference_type' => 'wallet_withdrawal',
                    'reference_id' => $locked->id,
                    'type' => 'withdrawal_refund',
                    'direction' => 'credit',
                    'amount' => $refund,
                    'balance_before' => $before,
                    'balance_after' => $after,
                    'status' => 'completed',
                    'description' => "Withdrawal rejected & refunded ({$locked->withdrawal_code}): {$reason}",
                ]);

                $lockedUser->wallet_balance = $after;
                $lockedUser->save();
            }

            $locked->update([
                'status' => 'rejected',
                'admin_notes' => $reason,
                'reviewed_at' => now(),
                'reviewed_by' => $admin->id,
            ]);

            $this->subscriptionEngine->notify(
                $lockedUser->id,
                null,
                'withdrawal_rejected',
                'Withdrawal Rejected',
                "Your withdrawal {$locked->withdrawal_code} was rejected and the held balance has been released. Reason: {$reason}"
            );

            return $locked->fresh();
        });
    }
}
