<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Subscription\Models\SubscriptionPayment;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Modules\Subscription\Models\UserSubscription;
use App\Modules\Task\Models\Task;
use App\Modules\Task\Models\TaskSubmission;
use App\Modules\Wallet\Models\WalletDeposit;
use App\Modules\Wallet\Models\WalletTransaction;
use App\Modules\Wallet\Models\WalletWithdrawal;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $totalDeposits = (float) WalletDeposit::where('status', 'approved')->sum('amount');
        $todayDeposits = (float) WalletDeposit::where('status', 'approved')->whereDate('reviewed_at', today())->sum('amount');
        $pendingDepositsAmount = (float) WalletDeposit::where('status', 'pending')->sum('amount');
        $pendingDepositsCount = WalletDeposit::where('status', 'pending')->count();
        $approvedDepositsCount = WalletDeposit::where('status', 'approved')->count();

        $totalWithdrawals = (float) WalletWithdrawal::where('status', 'approved')->sum('requested_amount');
        $totalWithdrawalsNetPaid = (float) WalletWithdrawal::where('status', 'approved')->sum('net_payable_amount');
        $todayWithdrawals = (float) WalletWithdrawal::where('status', 'approved')->whereDate('reviewed_at', today())->sum('requested_amount');
        $pendingWithdrawalsAmount = (float) WalletWithdrawal::where('status', 'pending')->sum('requested_amount');
        $pendingWithdrawalsCount = WalletWithdrawal::where('status', 'pending')->count();
        $approvedWithdrawalsCount = WalletWithdrawal::where('status', 'approved')->count();
        $totalWithdrawCommission = (float) WalletWithdrawal::where('status', 'approved')->sum('commission_amount');
        $todayWithdrawCommission = (float) WalletWithdrawal::where('status', 'approved')->whereDate('reviewed_at', today())->sum('commission_amount');
        $pendingWithdrawCommission = (float) WalletWithdrawal::where('status', 'pending')->sum('commission_amount');
        $avgWithdrawCommissionPercent = $totalWithdrawals > 0
            ? round(($totalWithdrawCommission / $totalWithdrawals) * 100, 2)
            : 0.0;

        $totalPackagesBought = UserSubscription::count();
        $todayPackagesBought = UserSubscription::whereDate('created_at', today())->count();
        $totalPackageRevenue = (float) UserSubscription::sum('purchase_amount');
        $todayPackageRevenue = (float) UserSubscription::whereDate('created_at', today())->sum('purchase_amount');

        $stats = [
            'total_users' => User::where('role', 'user')->count(),
            'active_plans' => SubscriptionPlan::where('status', 'active')->count(),
            'active_subscriptions' => UserSubscription::where('status', 'active')->where('expiration_date', '>', now())->count(),
            'pending_payments' => SubscriptionPayment::where('status', 'pending')->count(),
            'active_tasks' => Task::where('status', 'active')->count(),
            'pending_submissions' => TaskSubmission::whereIn('status', ['pending', 'under_review'])->count(),
            'approved_submissions' => TaskSubmission::where('status', 'approved')->count(),
            'total_rewards_credited' => (float) WalletTransaction::where('type', 'task_reward')->where('status', 'completed')->sum('amount'),

            // Finance & Package Accounting (Web + App Combined)
            'total_deposits' => $totalDeposits,
            'today_deposits' => $todayDeposits,
            'approved_deposits_count' => $approvedDepositsCount,
            'pending_deposits_amount' => $pendingDepositsAmount,
            'pending_deposits_count' => $pendingDepositsCount,

            'total_withdrawals' => $totalWithdrawals,
            'total_withdrawals_net_paid' => $totalWithdrawalsNetPaid,
            'today_withdrawals' => $todayWithdrawals,
            'approved_withdrawals_count' => $approvedWithdrawalsCount,
            'pending_withdrawals_amount' => $pendingWithdrawalsAmount,
            'pending_withdrawals_count' => $pendingWithdrawalsCount,
            'total_withdraw_commission' => $totalWithdrawCommission,
            'today_withdraw_commission' => $todayWithdrawCommission,
            'pending_withdraw_commission' => $pendingWithdrawCommission,
            'avg_withdraw_commission_percent' => $avgWithdrawCommissionPercent,

            'net_cash_flow' => $totalDeposits - $totalWithdrawalsNetPaid,
            'total_user_wallet_balance' => (float) User::where('role', 'user')->sum('wallet_balance'),

            'total_packages_bought' => $totalPackagesBought,
            'today_packages_bought' => $todayPackagesBought,
            'total_package_revenue' => $totalPackageRevenue,
            'today_package_revenue' => $todayPackageRevenue,
        ];

        $recentDeposits = WalletDeposit::with('user')
            ->latest()
            ->limit(6)
            ->get();

        $recentWithdrawals = WalletWithdrawal::with('user')
            ->latest()
            ->limit(6)
            ->get();

        $recentSubmissions = TaskSubmission::with(['user', 'task'])
            ->latest('submitted_at')
            ->limit(8)
            ->get();

        $pendingPayments = SubscriptionPayment::with(['user', 'plan', 'userSubscription'])
            ->where('status', 'pending')
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'stats',
            'recentDeposits',
            'recentWithdrawals',
            'recentSubmissions',
            'pendingPayments'
        ));
    }
}
