<?php

namespace App\Modules\Wallet\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Subscription\Services\SubscriptionEngineService;
use App\Modules\Task\Models\TaskSubmission;
use App\Modules\Wallet\Models\PaymentMethod;
use App\Modules\Wallet\Models\WalletDeposit;
use App\Modules\Wallet\Models\WalletTransaction;
use App\Modules\Wallet\Models\WalletWithdrawal;
use App\Modules\Wallet\Services\WalletFinanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class WalletApiController extends Controller
{
    public function __construct(
        private readonly SubscriptionEngineService $subscriptionEngine,
        private readonly WalletFinanceService $walletFinance
    ) {}

    public function paymentMethods(): JsonResponse
    {
        $methods = PaymentMethod::where('is_active', true)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get()
            ->map(fn (PaymentMethod $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'image_url' => $m->image_url,
                'code' => $m->code,
                'method_type' => $m->method_type ?? 'mobile_banking',
                'currency' => $m->currency ?? 'BDT',
                'account_number' => $m->account_number,
                'payment_link' => $m->payment_link,
                'account_type' => $m->account_type,
                'instructions' => $m->instructions,
                'supports_deposit' => (bool) $m->supports_deposit,
                'supports_withdrawal' => (bool) $m->supports_withdrawal,
                'withdrawal_commission_percent' => (float) $m->withdrawal_commission_percent,
                'min_withdrawal_amount' => $m->min_withdrawal_amount !== null ? (float) $m->min_withdrawal_amount : null,
                'max_withdrawal_amount' => $m->max_withdrawal_amount !== null ? (float) $m->max_withdrawal_amount : null,
            ]);

        return response()->json(['payment_methods' => $methods]);
    }

    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $activeSub = $this->subscriptionEngine->getActiveValidSubscription($user);

        $pendingEarnings = (float) TaskSubmission::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'under_review'])
            ->sum('requested_reward');

        $transactions = WalletTransaction::where('user_id', $user->id)
            ->latest()
            ->limit(100)
            ->get();

        $deposits = WalletDeposit::where('user_id', $user->id)
            ->latest()
            ->limit(30)
            ->get();

        $withdrawals = WalletWithdrawal::where('user_id', $user->id)
            ->latest()
            ->limit(30)
            ->get();

        $paymentMethods = PaymentMethod::where('is_active', true)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $settings = \App\Models\SiteSetting::current();
        $userCurrency = $user->preferred_currency;

        return response()->json([
            'currency' => $userCurrency,
            'usdt_to_bdt_rate' => $settings->usdt_rate,
            'available_balance' => (float) $user->wallet_balance,
            'available_balance_display' => $settings->convertFromBdt((float) $user->wallet_balance, $userCurrency),
            'available_balance_formatted' => $settings->formatMoney((float) $user->wallet_balance, $userCurrency),
            'pending_earnings' => round($pendingEarnings, 2),
            'pending_earnings_formatted' => $settings->formatMoney($pendingEarnings, $userCurrency),
            'has_active_subscription' => $activeSub !== null,
            'min_withdrawal_eligibility' => $activeSub ? (float) $activeSub->plan->min_withdrawal_eligibility : 0,
            'min_withdrawal_formatted' => $settings->formatMoney($activeSub ? (float) $activeSub->plan->min_withdrawal_eligibility : 0, $userCurrency),
            'can_withdraw' => $activeSub !== null && (float) $user->wallet_balance >= (float) $activeSub->plan->min_withdrawal_eligibility,
            'withdrawal_locked_reason' => $activeSub === null
                ? 'Purchase and activate a subscription package to withdraw your wallet balance.'
                : null,
            'payment_methods' => $paymentMethods,
            'deposits' => $deposits,
            'withdrawals' => $withdrawals,
            'transactions' => $transactions,
        ]);
    }

    public function deposit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'sender_number' => ['required', 'string', 'max:60'],
            'transaction_id' => ['required', 'string', 'max:120', 'unique:wallet_deposits,transaction_id'],
            'payment_proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $method = PaymentMethod::findOrFail($validated['payment_method_id']);
        $proofPath = null;
        if ($request->hasFile('payment_proof')) {
            $file = $request->file('payment_proof');
            $relDir = 'uploads/deposit_proofs/'.now()->format('Y/m');
            $dir = public_path($relDir);
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $filename = 'dep_'.now()->format('YmdHis').'_'.\Illuminate\Support\Str::random(8).'.'.strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $file->move($dir, $filename);
            $proofPath = $relDir.'/'.$filename;
        }

        try {
            $deposit = $this->walletFinance->requestDeposit(
                $request->user(),
                $method,
                (float) $validated['amount'],
                $validated['sender_number'],
                $validated['transaction_id'],
                $proofPath
            );

            return response()->json([
                'message' => 'Deposit submitted! Once Admin approves it, the money will be added to your wallet.',
                'deposit' => $deposit,
            ], 201);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function withdraw(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'account_number' => ['required', 'string', 'max:120'],
        ]);

        $method = PaymentMethod::findOrFail($validated['payment_method_id']);

        try {
            $withdrawal = $this->walletFinance->requestWithdrawal(
                $request->user(),
                $method,
                (float) $validated['amount'],
                $validated['account_number']
            );

            return response()->json([
                'message' => "Withdrawal request {$withdrawal->withdrawal_code} submitted! Commission: {$withdrawal->commission_percent}%.",
                'withdrawal' => $withdrawal,
            ], 201);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
