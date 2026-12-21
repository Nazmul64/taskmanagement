<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Referral\Models\ReferralRelationship;
use App\Modules\Subscription\Models\UserSubscription;
use App\Modules\Task\Models\Task;
use App\Modules\Task\Models\TaskSubmission;
use App\Modules\Task\Services\TaskAllocationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerDashboardController extends Controller
{
    public function __construct(
        private readonly TaskAllocationService $allocationService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $slotSummary = $this->allocationService->getDailySlotSummary($user);
        $activeSub = $slotSummary['subscription'];

        $pendingSubscription = null;
        if (! $activeSub) {
            $pendingSubscription = UserSubscription::with(['plan', 'payments'])
                ->where('user_id', $user->id)
                ->where('status', 'pending')
                ->latest()
                ->first();
        }

        $submissionsQuery = TaskSubmission::where('user_id', $user->id);
        $completedTasks = (clone $submissionsQuery)->whereIn('status', ['pending', 'under_review', 'approved'])->count();
        $pendingReviews = (clone $submissionsQuery)->whereIn('status', ['pending', 'under_review'])->count();
        $approvedTasks = (clone $submissionsQuery)->where('status', 'approved')->count();
        $rejectedTasks = (clone $submissionsQuery)->where('status', 'rejected')->count();
        $resubmitCount = (clone $submissionsQuery)->where('status', 'resubmission_required')->count();

        $totalEarned = (float) TaskSubmission::where('user_id', $user->id)
            ->where('status', 'approved')
            ->sum('approved_reward') + (float) $user->referral_balance;

        $availableJobsCount = Task::where('status', 'active')
            ->where(fn ($q) => $q->whereNull('start_date')->orWhere('start_date', '<=', now()))
            ->where(fn ($q) => $q->whereNull('expiration_date')->orWhere('expiration_date', '>', now()))
            ->where(function ($q) use ($activeSub) {
                $q->whereNull('subscription_plan_id');
                if ($activeSub) {
                    $q->orWhere('subscription_plan_id', $activeSub->subscription_plan_id);
                }
            })
            ->count();

        $topReferrers = ReferralRelationship::selectRaw('parent_user_id, COUNT(*) as referrals_count')
            ->groupBy('parent_user_id')
            ->orderByDesc('referrals_count')
            ->limit(5)
            ->with('parent:id,name,avatar')
            ->get();

        $todayApprovedEarnings = (float) TaskSubmission::where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereDate('reviewed_at', today())
            ->sum('approved_reward');

        $pendingEarnings = (float) TaskSubmission::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'under_review'])
            ->sum('requested_reward');

        $recentSubmissions = TaskSubmission::with(['task.category', 'evidences'])
            ->where('user_id', $user->id)
            ->latest('submitted_at')
            ->limit(5)
            ->get();

        $recentNotifications = $user->platformNotifications()
            ->latest()
            ->limit(5)
            ->get();

        $notices = \App\Models\Notice::activeCached();

        return view('customer.dashboard', compact(
            'user',
            'slotSummary',
            'activeSub',
            'pendingSubscription',
            'completedTasks',
            'pendingReviews',
            'approvedTasks',
            'rejectedTasks',
            'resubmitCount',
            'totalEarned',
            'availableJobsCount',
            'topReferrers',
            'todayApprovedEarnings',
            'pendingEarnings',
            'recentSubmissions',
            'recentNotifications',
            'notices'
        ));
    }
}
