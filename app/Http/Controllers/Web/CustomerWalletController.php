<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Subscription\Services\SubscriptionEngineService;
use App\Modules\Task\Models\TaskSubmission;
use App\Modules\Wallet\Models\PaymentMethod;
use App\Modules\Wallet\Models\WalletDeposit;
use App\Modules\Wallet\Models\WalletTransaction;
use App\Modules\Wallet\Models\WalletWithdrawal;
use App\Modules\Wallet\Services\WalletFinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerWalletController extends Controller
{
    public function __construct(
        private readonly SubscriptionEngineService $subscriptionEngine,
        private readonly WalletFinanceService $walletFinance
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $activeSub = $this->subscriptionEngine->getActiveValidSubscription($user);

        $pendingEarnings = (float) TaskSubmission::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'under_review'])
            ->sum('requested_reward');

        $minWithdrawal = $activeSub ? (float) $activeSub->plan->min_withdrawal_eligibility : 0;
        $availableBalance = (float) $user->wallet_balance;
        $canWithdraw = $activeSub !== null && $availableBalance >= $minWithdrawal;

        $depositMethods = PaymentMethod::where('is_active', true)
            ->where('supports_deposit', true)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $withdrawalMethods = PaymentMethod::where('is_active', true)
            ->where('supports_withdrawal', true)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $deposits = WalletDeposit::where('user_id', $user->id)->latest()->limit(15)->get();
        $withdrawals = WalletWithdrawal::where('user_id', $user->id)->latest()->limit(15)->get();
        $transactions = WalletTransaction::where('user_id', $user->id)->latest()->paginate(20);

        return view('customer.wallet.index', compact(
            'user',
            'activeSub',
            'availableBalance',
            'pendingEarnings',
            'minWithdrawal',
            'canWithdraw',
            'depositMethods',
            'withdrawalMethods',
            'deposits',
            'withdrawals',
            'transactions'
        ));
    }

    public function depositPage(Request $request): View
    {
        $user = $request->user();
        $activeSub = $this->subscriptionEngine->getActiveValidSubscription($user);
        $availableBalance = (float) $user->wallet_balance;
        $depositMethods = PaymentMethod::where('is_active', true)
            ->where('supports_deposit', true)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();
        $deposits = WalletDeposit::where('user_id', $user->id)->latest()->limit(15)->get();

        return view('customer.wallet.deposit', compact('user', 'activeSub', 'availableBalance', 'depositMethods', 'deposits'));
    }

    public function withdrawPage(Request $request): View
    {
        $user = $request->user();
        $activeSub = $this->subscriptionEngine->getActiveValidSubscription($user);
        $availableBalance = (float) $user->wallet_balance;
        $minWithdrawal = $activeSub ? (float) $activeSub->plan->min_withdrawal_eligibility : 0;
        $canWithdraw = $activeSub !== null && $availableBalance >= $minWithdrawal;
        $withdrawalMethods = PaymentMethod::where('is_active', true)
            ->where('supports_withdrawal', true)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();
        $withdrawals = WalletWithdrawal::where('user_id', $user->id)->latest()->limit(15)->get();

        return view('customer.wallet.withdraw', compact('user', 'activeSub', 'availableBalance', 'minWithdrawal', 'canWithdraw', 'withdrawalMethods', 'withdrawals'));
    }

    public function deposit(Request $request): RedirectResponse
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

            $amtLabel = $deposit->currency === 'USDT'
                ? '$'.number_format((float) $deposit->input_amount, 2).' USDT (≈ ৳'.number_format((float) $deposit->amount, 2).')'
                : '৳'.number_format((float) $deposit->amount, 2);

            return back()->with('success', "Deposit {$deposit->deposit_code} submitted! Once Admin approves, {$amtLabel} will be added to your wallet.");
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function withdraw(Request $request): RedirectResponse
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

            $netLabel = $withdrawal->currency === 'USDT'
                ? '$'.number_format((float) $withdrawal->net_payable_amount / max(1, (float) $withdrawal->exchange_rate), 2).' USDT'
                : '৳'.number_format((float) $withdrawal->net_payable_amount, 2);

            return back()->with('success', "Withdrawal {$withdrawal->withdrawal_code} submitted! Commission: {$withdrawal->commission_percent}%, Net Payable: {$netLabel}.");
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function statement(Request $request): View
    {
        $user = $request->user();
        $from = $request->query('from', now()->subDays(30)->toDateString());
        $to = $request->query('to', now()->toDateString());

        $baseQuery = WalletTransaction::where('user_id', $user->id)
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to));

        $moneyIn = (float) (clone $baseQuery)->where('direction', 'credit')->sum('amount');
        $moneyOut = (float) (clone $baseQuery)->where('direction', 'debit')->sum('amount');
        $netChange = round($moneyIn - $moneyOut, 2);
        $currentBalance = (float) $user->wallet_balance;

        $transactions = (clone $baseQuery)->latest()->paginate(25)->withQueryString();
        $deposits = WalletDeposit::where('user_id', $user->id)->latest()->limit(20)->get();

        return view('customer.wallet.statement', compact(
            'user',
            'from',
            'to',
            'moneyIn',
            'moneyOut',
            'netChange',
            'currentBalance',
            'transactions',
            'deposits'
        ));
    }

    public function exportStatementCsv(Request $request): StreamedResponse
    {
        $user = $request->user();
        $from = $request->query('from');
        $to = $request->query('to');

        $rows = WalletTransaction::where('user_id', $user->id)
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->latest()
            ->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date & Time', 'Type', 'Direction', 'Description', 'Amount (BDT)', 'Balance After (BDT)']);
            foreach ($rows as $tx) {
                fputcsv($out, [
                    $tx->created_at?->format('Y-m-d H:i:s'),
                    $tx->type,
                    $tx->direction,
                    $tx->description,
                    ($tx->direction === 'credit' ? '+' : '-').$tx->amount,
                    $tx->balance_after,
                ]);
            }
            fclose($out);
        }, 'wallet_statement_'.now()->format('Ymd_His').'.csv', ['Content-Type' => 'text/csv']);
    }
}
