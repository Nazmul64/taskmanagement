<?php

namespace App\Modules\Referral\Services;

use App\Models\User;
use App\Modules\Referral\Models\ReferralCommission;
use App\Modules\Referral\Models\ReferralCommissionLevel;
use App\Modules\Referral\Models\ReferralCommissionReversal;
use App\Modules\Referral\Models\ReferralCommissionRule;
use App\Modules\Referral\Models\ReferralSetting;
use App\Modules\Subscription\Models\SubscriptionPayment;
use App\Modules\Subscription\Services\SubscriptionEngineService;
use App\Modules\Wallet\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ReferralCommissionService
{
    public function __construct(
        private readonly ReferralNetworkService $networkService,
        private readonly ReferralService $referralService,
        private readonly SubscriptionEngineService $subscriptionEngine
    ) {}

    /**
     * Generates multi-level referral commissions ONLY after a verified SubscriptionPayment.
     * Atomic, idempotent, and snapshots rules per purchase so future Admin changes never alter past rows.
     *
     * @return ReferralCommission[]
     */
    public function generateForSubscriptionPayment(SubscriptionPayment $payment): array
    {
        if ($payment->status !== 'verified') {
            return [];
        }

        $settings = ReferralSetting::current();
        if (! $settings->is_enabled) {
            return [];
        }

        $purchaseAmount = (float) $payment->amount;
        if ($purchaseAmount <= 0) {
            return [];
        }

        $buyer = User::find($payment->user_id);
        if (! $buyer || ! $buyer->referred_by_user_id) {
            return [];
        }

        $ancestors = $this->networkService->getAncestors($buyer, (int) $settings->max_active_levels);
        if (empty($ancestors)) {
            return [];
        }

        $globalLevels = ReferralCommissionLevel::where('is_active', true)
            ->orderBy('level_number')
            ->get()
            ->keyBy('level_number');

        $packageRules = $settings->package_wise_commission_enabled
            ? ReferralCommissionRule::where('subscription_plan_id', $payment->subscription_plan_id)
                ->where('is_active', true)
                ->get()
                ->keyBy('level_number')
            : collect();

        $maxTotalAllowed = round($purchaseAmount * ((float) $settings->max_total_commission_percent) / 100, 2);
        $runningTotal = 0.0;
        $created = [];

        return DB::transaction(function () use (
            $payment,
            $buyer,
            $ancestors,
            $globalLevels,
            $packageRules,
            $settings,
            $purchaseAmount,
            $maxTotalAllowed,
            &$runningTotal,
            &$created
        ) {
            foreach ($ancestors as $levelNum => $beneficiary) {
                if ($beneficiary->id === $buyer->id || ! $beneficiary->is_active || $beneficiary->referral_suspended) {
                    continue;
                }

                // Idempotency guard: never generate duplicate commission for same payment + beneficiary + level
                if (ReferralCommission::where('subscription_payment_id', $payment->id)
                    ->where('beneficiary_user_id', $beneficiary->id)
                    ->where('level_number', $levelNum)
                    ->exists()) {
                    continue;
                }

                // Prefer package-wise rule when enabled & present, else fallback to global level rule
                $rule = $packageRules->get($levelNum) ?? $globalLevels->get($levelNum);
                if (! $rule || ! $rule->is_active) {
                    continue;
                }

                if ($purchaseAmount < (float) $rule->min_purchase_amount) {
                    continue;
                }

                $type = $rule->commission_type;
                $rate = (float) $rule->commission_value;
                $amount = $type === 'percentage'
                    ? round(($purchaseAmount * $rate) / 100, 2)
                    : round($rate, 2);

                if ($rule->max_commission_amount !== null && $amount > (float) $rule->max_commission_amount) {
                    $amount = (float) $rule->max_commission_amount;
                }

                if ($amount <= 0) {
                    continue;
                }

                // Enforce platform-wide max_total_commission_percent cap
                if ($maxTotalAllowed > 0 && ($runningTotal + $amount) > $maxTotalAllowed) {
                    $amount = round(max(0, $maxTotalAllowed - $runningTotal), 2);
                    if ($amount <= 0) {
                        break;
                    }
                }

                $runningTotal += $amount;

                // Fraud heuristics: flag burst or suspicious repeat without auto-deleting legitimate referrals
                $recentFromSameBuyer = ReferralCommission::where('referred_user_id', $buyer->id)
                    ->where('created_at', '>=', now()->subHours(24))
                    ->count();
                $isFlagged = $recentFromSameBuyer >= 5;
                $fraudReason = $isFlagged ? 'High frequency purchases from same referred user within 24h' : null;

                $commission = ReferralCommission::create([
                    'commission_code' => 'RCM-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
                    'beneficiary_user_id' => $beneficiary->id,
                    'referred_user_id' => $buyer->id,
                    'subscription_payment_id' => $payment->id,
                    'subscription_plan_id' => $payment->subscription_plan_id,
                    'level_number' => $levelNum,
                    'commission_type' => $type,
                    'commission_rate' => $rate,
                    'purchase_amount' => $purchaseAmount,
                    'commission_amount' => $amount,
                    'status' => 'pending',
                    'credited_to_wallet' => false,
                    'is_flagged_fraud' => $isFlagged,
                    'fraud_reason' => $fraudReason,
                    'rule_snapshot' => [
                        'source' => $packageRules->has($levelNum) ? 'package_rule' : 'global_level',
                        'level_number' => $levelNum,
                        'commission_type' => $type,
                        'commission_rate' => $rate,
                        'min_purchase_amount' => (float) $rule->min_purchase_amount,
                        'max_commission_amount' => $rule->max_commission_amount !== null ? (float) $rule->max_commission_amount : null,
                        'purchase_amount' => $purchaseAmount,
                        'plan_id' => $payment->subscription_plan_id,
                        'payment_id' => $payment->id,
                    ],
                ]);

                if ($settings->auto_approve_commissions && ! $isFlagged && (int) $settings->commission_hold_days === 0) {
                    $commission = $this->approveCommission($commission, null);
                }

                $created[] = $commission;
            }

            if (! empty($created)) {
                $this->referralService->audit(
                    $buyer->id,
                    'commissions_generated',
                    'Generated '.count($created)." referral commission(s) totaling ৳{$runningTotal} for subscription payment #{$payment->id}",
                    ['payment_id' => $payment->id, 'total_commission' => $runningTotal]
                );
            }

            return $created;
        });
    }

    /**
     * Approves a pending referral commission and credits BOTH wallet_balance & referral_balance
     * with a separate 'referral_commission' ledger entry.
     */
    public function approveCommission(ReferralCommission $commission, ?User $admin = null): ReferralCommission
    {
        return DB::transaction(function () use ($commission, $admin) {
            $locked = ReferralCommission::where('id', $commission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'approved' || $locked->credited_to_wallet) {
                throw new RuntimeException('This referral commission has already been approved and credited.');
            }

            if ($locked->status !== 'pending') {
                throw new RuntimeException('Only pending referral commissions can be approved.');
            }

            $beneficiary = User::where('id', $locked->beneficiary_user_id)->lockForUpdate()->firstOrFail();
            $amount = (float) $locked->commission_amount;
            $before = (float) $beneficiary->wallet_balance;
            $after = round($before + $amount, 2);

            WalletTransaction::create([
                'user_id' => $beneficiary->id,
                'idempotency_key' => 'referral_commission:'.$locked->id,
                'reference_type' => 'referral_commission',
                'reference_id' => $locked->id,
                'type' => 'referral_commission',
                'direction' => 'credit',
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'status' => 'completed',
                'description' => "Level {$locked->level_number} Referral Commission ({$locked->commission_code}) approved",
                'meta' => [
                    'commission_id' => $locked->id,
                    'level_number' => $locked->level_number,
                    'referred_user_id' => $locked->referred_user_id,
                    'subscription_payment_id' => $locked->subscription_payment_id,
                ],
            ]);

            $beneficiary->wallet_balance = $after;
            $beneficiary->referral_balance = round(((float) $beneficiary->referral_balance) + $amount, 2);
            $beneficiary->save();

            $locked->update([
                'status' => 'approved',
                'credited_to_wallet' => true,
                'approved_at' => now(),
                'approved_by' => $admin?->id,
            ]);

            $this->subscriptionEngine->notify(
                $beneficiary->id,
                null,
                'referral_commission_approved',
                'Referral Commission Credited!',
                "You earned ৳{$amount} (Level {$locked->level_number} commission {$locked->commission_code}) from your referral network!"
            );

            $this->referralService->audit(
                $admin?->id,
                'commission_approved',
                "Approved referral commission {$locked->commission_code} (৳{$amount}) for user #{$beneficiary->id}",
                ['commission_id' => $locked->id, 'amount' => $amount]
            );

            return $locked->fresh();
        });
    }

    public function rejectCommission(ReferralCommission $commission, User $admin, string $reason): ReferralCommission
    {
        return DB::transaction(function () use ($commission, $admin, $reason) {
            $locked = ReferralCommission::where('id', $commission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                throw new RuntimeException('Only pending commissions can be rejected.');
            }

            $locked->update([
                'status' => 'rejected',
                'rejection_reason' => $reason,
                'approved_by' => $admin->id,
            ]);

            $this->referralService->audit(
                $admin->id,
                'commission_rejected',
                "Rejected referral commission {$locked->commission_code}: {$reason}",
                ['commission_id' => $locked->id]
            );

            return $locked->fresh();
        });
    }

    /**
     * Reverses a pending or approved commission (e.g. on subscription refund/chargeback).
     * Never deletes commission records!
     */
    public function reverseCommission(ReferralCommission $commission, ?User $admin, string $reason): ReferralCommission
    {
        return DB::transaction(function () use ($commission, $admin, $reason) {
            $locked = ReferralCommission::where('id', $commission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'reversed') {
                throw new RuntimeException('This commission has already been reversed.');
            }

            $walletDeducted = false;
            $amount = (float) $locked->commission_amount;

            if ($locked->credited_to_wallet && $amount > 0) {
                $beneficiary = User::where('id', $locked->beneficiary_user_id)->lockForUpdate()->firstOrFail();
                $before = (float) $beneficiary->wallet_balance;
                $deduct = min($before, $amount);
                $after = round($before - $deduct, 2);

                if ($deduct > 0) {
                    WalletTransaction::create([
                        'user_id' => $beneficiary->id,
                        'idempotency_key' => 'referral_reversal:'.$locked->id,
                        'reference_type' => 'referral_commission',
                        'reference_id' => $locked->id,
                        'type' => 'referral_commission_reversal',
                        'direction' => 'debit',
                        'amount' => $deduct,
                        'balance_before' => $before,
                        'balance_after' => $after,
                        'status' => 'completed',
                        'description' => "Referral Commission Reversed ({$locked->commission_code}): {$reason}",
                    ]);

                    $beneficiary->wallet_balance = $after;
                    $beneficiary->referral_balance = round(max(0, ((float) $beneficiary->referral_balance) - $deduct), 2);
                    $beneficiary->save();
                    $walletDeducted = true;
                }
            }

            ReferralCommissionReversal::create([
                'referral_commission_id' => $locked->id,
                'reversed_by' => $admin?->id,
                'reversed_amount' => $amount,
                'reason' => $reason,
                'wallet_deducted' => $walletDeducted,
            ]);

            $locked->update([
                'status' => 'reversed',
                'rejection_reason' => $reason,
            ]);

            $this->subscriptionEngine->notify(
                $locked->beneficiary_user_id,
                null,
                'referral_commission_reversed',
                'Referral Commission Reversed',
                "Referral commission {$locked->commission_code} (৳{$amount}) was reversed. Reason: {$reason}"
            );

            $this->referralService->audit(
                $admin?->id,
                'commission_reversed',
                "Reversed referral commission {$locked->commission_code}: {$reason}",
                ['commission_id' => $locked->id, 'wallet_deducted' => $walletDeducted]
            );

            return $locked->fresh();
        });
    }
}
