<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Audit\Services\AdminAuditService;
use App\Modules\Subscription\Models\UserSubscription;
use App\Modules\Wallet\Models\WalletDeposit;
use App\Modules\Wallet\Models\WalletTransaction;
use App\Modules\Wallet\Models\WalletWithdrawal;
use App\Modules\Wallet\Services\WalletLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class UserAdminController extends Controller
{
    public function __construct(
        private readonly WalletLedgerService $walletLedger,
        private readonly AdminAuditService $auditService
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');

        $users = User::where('role', 'user')
            ->withCount([
                'subscriptions as active_subscriptions_count' => fn ($q) => $q
                    ->where('status', 'active')
                    ->where('expiration_date', '>', now()),
            ])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('referral_code', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'blocked', fn ($q) => $q->where('is_active', false))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'total' => User::where('role', 'user')->count(),
            'active' => User::where('role', 'user')->where('is_active', true)->count(),
            'blocked' => User::where('role', 'user')->where('is_active', false)->count(),
            'total_balance' => (float) User::where('role', 'user')->sum('wallet_balance'),
        ];

        return view('admin.users.index', compact('users', 'summary', 'search', 'status'));
    }

    public function show(User $user): View
    {
        if ($user->isAdmin()) {
            abort(404);
        }

        $stats = [
            'total_deposited' => (float) WalletDeposit::where('user_id', $user->id)->where('status', 'approved')->sum('amount'),
            'total_withdrawn' => (float) WalletWithdrawal::where('user_id', $user->id)->where('status', 'approved')->sum('requested_amount'),
            'active_subscriptions' => UserSubscription::where('user_id', $user->id)->where('status', 'active')->where('expiration_date', '>', now())->count(),
            'total_subscriptions' => UserSubscription::where('user_id', $user->id)->count(),
        ];

        $deposits = WalletDeposit::where('user_id', $user->id)->latest()->limit(10)->get();
        $withdrawals = WalletWithdrawal::where('user_id', $user->id)->latest()->limit(10)->get();
        $transactions = WalletTransaction::where('user_id', $user->id)->latest()->limit(15)->get();
        $subscriptions = UserSubscription::with('plan')->where('user_id', $user->id)->latest()->limit(10)->get();

        return view('admin.users.show', compact('user', 'stats', 'deposits', 'withdrawals', 'transactions', 'subscriptions'));
    }

    public function toggleBlock(Request $request, User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            return back()->with('error', 'Admin accounts cannot be blocked here.');
        }

        $wasActive = (bool) $user->is_active;
        $user->is_active = ! $wasActive;
        $user->save();

        if (! $user->is_active) {
            // Immediately log out from Flutter App (Sanctum) & web remember tokens
            $user->tokens()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $actionLabel = $user->is_active ? 'unblocked' : 'blocked';
        $this->auditService->log(
            'users',
            $user->is_active ? 'user_unblocked' : 'user_blocked',
            "Admin {$actionLabel} user #{$user->id} ({$user->email})",
            $user,
            ['is_active' => $wasActive],
            ['is_active' => $user->is_active],
            $request->user()->id
        );

        return back()->with(
            'success',
            $user->is_active
                ? "User '{$user->name}' has been UNBLOCKED and can log in again."
                : "User '{$user->name}' has been BLOCKED and logged out from Web & App."
        );
    }

    public function adjustBalance(Request $request, User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            return back()->with('error', 'Cannot adjust admin balance here.');
        }

        $validated = $request->validate([
            'direction' => ['required', 'in:credit,debit'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:10000000'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $note = trim((string) ($validated['description'] ?? ''));
        if ($note === '') {
            $note = $validated['direction'] === 'credit'
                ? 'Manual balance added by Admin'
                : 'Manual balance deducted by Admin';
        }

        try {
            $this->walletLedger->adjustBalance(
                $user,
                $validated['direction'],
                (float) $validated['amount'],
                $note,
                $request->user()->id
            );

            $verb = $validated['direction'] === 'credit' ? 'Added' : 'Deducted';

            return back()->with('success', "{$verb} ৳".number_format((float) $validated['amount'], 2)." for {$user->name}. New balance: ৳".number_format((float) $user->fresh()->wallet_balance, 2));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
