<?php

namespace App\Modules\Wallet\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Wallet\Models\WalletDeposit;
use App\Modules\Wallet\Models\WalletTransaction;
use App\Modules\Wallet\Models\WalletWithdrawal;
use App\Modules\Wallet\Services\WalletFinanceService;
use App\Modules\Wallet\Services\WalletLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class WalletAdminController extends Controller
{
    public function __construct(
        private readonly WalletLedgerService $walletLedger,
        private readonly WalletFinanceService $walletFinance
    ) {}

    public function index(): View
    {
        $deposits = WalletDeposit::with('user')
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->limit(50)
            ->get();

        $withdrawals = WalletWithdrawal::with('user')
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->limit(50)
            ->get();

        $transactions = WalletTransaction::with('user')->latest()->paginate(25);
        $users = User::where('role', 'user')->orderBy('name')->get();

        return view('admin.wallet.index', compact('deposits', 'withdrawals', 'transactions', 'users'));
    }

    public function approveDeposit(Request $request, WalletDeposit $deposit): RedirectResponse
    {
        try {
            $this->walletFinance->approveDeposit($deposit, $request->user(), $request->input('notes'));

            return back()->with('success', "Deposit {$deposit->deposit_code} approved! ৳{$deposit->amount} credited to user's wallet.");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function rejectDeposit(Request $request, WalletDeposit $deposit): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $this->walletFinance->rejectDeposit($deposit, $request->user(), $validated['reason']);

            return back()->with('success', "Deposit {$deposit->deposit_code} rejected.");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function approveWithdrawal(Request $request, WalletWithdrawal $withdrawal): RedirectResponse
    {
        try {
            $this->walletFinance->approveWithdrawal($withdrawal, $request->user(), $request->input('notes'));

            return back()->with('success', "Withdrawal {$withdrawal->withdrawal_code} marked as approved & paid!");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function rejectWithdrawal(Request $request, WalletWithdrawal $withdrawal): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $this->walletFinance->rejectWithdrawal($withdrawal, $request->user(), $validated['reason']);

            return back()->with('success', "Withdrawal {$withdrawal->withdrawal_code} rejected and ৳{$withdrawal->requested_amount} refunded to user wallet.");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function adjust(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'direction' => ['required', 'in:credit,debit'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        $user = User::findOrFail($validated['user_id']);

        try {
            $this->walletLedger->adjustBalance(
                $user,
                $validated['direction'],
                (float) $validated['amount'],
                $validated['description'],
                $request->user()->id
            );

            return back()->with('success', 'Wallet balance adjusted and recorded in ledger.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
