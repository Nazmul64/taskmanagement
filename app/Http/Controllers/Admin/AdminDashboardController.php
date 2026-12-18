<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Subscription\Models\SubscriptionPayment;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Modules\Subscription\Models\UserSubscription;
use App\Modules\Task\Models\Task;
use App\Modules\Task\Models\TaskSubmission;
use App\Modules\Wallet\Models\WalletTransaction;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_users' => User::where('role', 'user')->count(),
            'active_plans' => SubscriptionPlan::where('status', 'active')->count(),
            'active_subscriptions' => UserSubscription::where('status', 'active')->where('expiration_date', '>', now())->count(),
            'pending_payments' => SubscriptionPayment::where('status', 'pending')->count(),
            'active_tasks' => Task::where('status', 'active')->count(),
            'pending_submissions' => TaskSubmission::whereIn('status', ['pending', 'under_review'])->count(),
            'approved_submissions' => TaskSubmission::where('status', 'approved')->count(),
            'total_rewards_credited' => (float) WalletTransaction::where('type', 'task_reward')->where('status', 'completed')->sum('amount'),
        ];

        $recentSubmissions = TaskSubmission::with(['user', 'task'])
            ->latest('submitted_at')
            ->limit(8)
            ->get();

        $pendingPayments = SubscriptionPayment::with(['user', 'plan', 'userSubscription'])
            ->where('status', 'pending')
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentSubmissions', 'pendingPayments'));
    }
}
