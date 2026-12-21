<?php

namespace App\Modules\Task\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Task\Models\Task;
use App\Modules\Task\Models\TaskAllocation;
use App\Modules\Task\Models\TaskCategory;
use App\Modules\Task\Models\TaskSubmission;
use App\Modules\Task\Services\TaskAllocationService;
use App\Modules\Task\Services\TaskService;
use App\Modules\Task\Services\TaskSubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class TaskApiController extends Controller
{
    public function __construct(
        private readonly TaskAllocationService $allocationService,
        private readonly TaskSubmissionService $submissionService,
        private readonly TaskService $taskService
    ) {}

    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $slotSummary = $this->allocationService->getDailySlotSummary($user);
        $sub = $slotSummary['subscription'];

        $submissionsQuery = TaskSubmission::where('user_id', $user->id);
        $completedTasks = (clone $submissionsQuery)->whereIn('status', ['pending', 'under_review', 'approved'])->count();
        $pendingReviews = (clone $submissionsQuery)->whereIn('status', ['pending', 'under_review'])->count();
        $approvedTasks = (clone $submissionsQuery)->where('status', 'approved')->count();
        $todayApprovedEarnings = (float) TaskSubmission::where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereDate('reviewed_at', today())
            ->sum('approved_reward');
        $pendingEarnings = (float) TaskSubmission::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'under_review'])
            ->sum('requested_reward');

        $settings = \App\Models\SiteSetting::current();
        $curr = $user->preferred_currency;

        return response()->json([
            'user_name' => $user->name,
            'country' => $user->country ?? 'Bangladesh',
            'currency' => $curr,
            'usdt_to_bdt_rate' => $settings->usdt_rate,
            'kyc_status' => $user->kyc_status ?? 'unverified',
            'kyc_verified' => (bool) $user->kyc_verified,
            'active_subscription' => $sub !== null,
            'is_free_trial_mode' => $slotSummary['is_free_trial_mode'],
            'free_trial_slots' => [
                'limit' => $slotSummary['free_trial_limit'],
                'used' => $slotSummary['free_trial_used'],
                'remaining' => $slotSummary['free_trial_remaining'],
            ],
            'package_name' => $sub?->plan?->name ?? 'Free Trial (3 Tasks)',
            'subscription_expiration_date' => $sub?->expiration_date?->toIso8601String(),
            'remaining_validity_days' => $sub?->remaining_days ?? 0,
            'today_task_slots' => [
                'daily_limit' => $slotSummary['daily_limit'],
                'used_today' => $slotSummary['used_today'],
                'remaining_today' => $slotSummary['remaining_today'],
                'is_cooldown_locked' => $slotSummary['is_cooldown_locked'],
                'is_locked' => $slotSummary['is_locked'],
                'reset_hours' => $slotSummary['reset_hours'],
                'next_unlock_at' => $slotSummary['next_unlock_at'],
                'unlock_in_seconds' => $slotSummary['unlock_in_seconds'],
                'per_task_reward' => $slotSummary['per_task_reward'],
                'daily_earning_amount' => $slotSummary['daily_earning_amount'],
            ],
            'completed_tasks' => $completedTasks,
            'pending_reviews' => $pendingReviews,
            'approved_tasks' => $approvedTasks,
            'today_approved_earnings' => round($todayApprovedEarnings, 2),
            'today_approved_earnings_formatted' => $settings->formatMoney($todayApprovedEarnings, $curr),
            'available_wallet_balance' => (float) $user->wallet_balance,
            'available_wallet_balance_display' => $settings->convertFromBdt((float) $user->wallet_balance, $curr),
            'available_wallet_balance_formatted' => $settings->formatMoney((float) $user->wallet_balance, $curr),
            'pending_earnings' => round($pendingEarnings, 2),
            'pending_earnings_formatted' => $settings->formatMoney($pendingEarnings, $curr),
            'unread_notifications' => $user->platformNotifications()->where('is_read', false)->count(),
        ]);
    }

    public function categories(): JsonResponse
    {
        $categories = TaskCategory::where('is_active', true)
            ->orderBy('display_order')
            ->get();

        return response()->json(['categories' => $categories]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $slotSummary = $this->allocationService->getDailySlotSummary($user);
        $sub = $slotSummary['subscription'];

        $completedTaskIds = TaskSubmission::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'under_review', 'approved', 'resubmission_required'])
            ->pluck('task_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
        $remainingLimit = max(1, (int) ($slotSummary['remaining_today'] ?? $slotSummary['daily_limit'] ?? 3));
        $location = trim((string) $request->query('location', 'anywhere'));

        if ($slotSummary['is_locked'] ?? false) {
            $tasks = collect();
        } else {
            $isFreeTrial = ! ($slotSummary['has_active_subscription'] ?? false);
            $tasks = Task::with(['category', 'client:id,name,avatar', 'creator:id,name,avatar'])
                ->withCount(['submissions as active_submissions_count' => fn ($q) => $q->whereIn('status', ['pending', 'under_review', 'approved'])])
                ->where('status', 'active')
                ->when(! empty($completedTaskIds), fn ($q) => $q->whereNotIn('id', $completedTaskIds))
                ->where(fn ($q) => $q->whereNull('start_date')->orWhere('start_date', '<=', now()))
                ->where(fn ($q) => $q->whereNull('expiration_date')->orWhere('expiration_date', '>', now()))
                ->when(! $isFreeTrial, function ($q) use ($slotSummary) {
                    $q->where(function ($pq) use ($slotSummary) {
                        $pq->whereNull('subscription_plan_id');
                        $activePlanIds = $slotSummary['active_plan_ids'] ?? [];
                        if (! empty($activePlanIds)) {
                            $pq->orWhereIn('subscription_plan_id', $activePlanIds);
                        }
                    });
                })
                ->when($request->filled('category_id'), fn ($q) => $q->where('task_category_id', $request->integer('category_id')))
                ->when($location !== '' && $location !== 'anywhere', function ($q) use ($location) {
                    if ($location === 'international') {
                        $q->where('location_type', 'international');
                    } else {
                        $q->where(function ($lq) use ($location) {
                            $lq->where('location_type', 'international')
                                ->orWhereJsonContains('target_countries', $location);
                        });
                    }
                })
                ->when($isFreeTrial, fn ($q) => $q->orderByRaw('CASE WHEN subscription_plan_id IS NULL THEN 0 ELSE 1 END'))
                ->orderBy('display_order')
                ->orderBy('id')
                ->limit($remainingLimit)
                ->get()
                ->map(function (Task $task) use ($sub) {
                    $dynamicReward = $sub ? $this->taskService->calculateRewardForUser($task, $sub) : (float) $task->reward_amount;
                    $poster = $task->client ?? $task->creator;
                    $limit = $task->worker_limit ?? $task->max_submissions ?? 100;
                    $done = (int) ($task->active_submissions_count ?? 0);

                    return [
                        'id' => $task->id,
                        'title' => $task->title,
                        'platform_type' => $task->platform_type ?? 'general',
                        'display_order' => (int) $task->display_order,
                        'category' => $task->category?->name,
                        'subcategory_name' => $task->subcategory_name,
                        'category_id' => $task->task_category_id,
                        'location_type' => $task->location_type ?? 'international',
                        'target_countries' => $task->target_countries ?? [],
                        'poster_name' => $poster?->name ?? 'Admin',
                        'poster_avatar_url' => $poster?->avatar_url,
                        'posted_by_role' => $task->posted_by_role ?? 'admin',
                        'worker_limit' => (int) $limit,
                        'completed_count' => $done,
                        'slots_left' => max(0, (int) $limit - $done),
                        'description' => $task->description,
                        'instructions' => $task->instructions,
                        'reference_url' => $task->reference_url,
                        'image_url' => $task->image ? (str_starts_with($task->image, 'uploads/') ? asset($task->image) : asset('storage/'.$task->image)) : null,
                        'reward_amount' => $dynamicReward,
                        'required_evidence_type' => $task->required_evidence_type,
                        'required_stay_seconds' => $task->required_stay_seconds,
                        'requires_ad_click' => (bool) $task->requires_ad_click,
                        'ad_title' => $task->ad_title,
                        'ad_url' => $task->ad_url,
                        'allow_multiple_evidence' => $task->allow_multiple_evidence,
                        'max_evidence_size_kb' => $task->max_evidence_size_kb,
                        'estimated_completion_minutes' => $task->estimated_completion_minutes,
                        'verification_method' => $task->verification_method,
                        'expiration_date' => $task->expiration_date?->toIso8601String(),
                        'submitted_today' => false,
                    ];
                })
                ->values();
        }

        return response()->json([
            'slot_summary' => [
                'has_active_subscription' => $slotSummary['has_active_subscription'],
                'is_free_trial_mode' => $slotSummary['is_free_trial_mode'],
                'free_trial_limit' => $slotSummary['free_trial_limit'],
                'free_trial_used' => $slotSummary['free_trial_used'],
                'free_trial_remaining' => $slotSummary['free_trial_remaining'],
                'daily_limit' => $slotSummary['daily_limit'],
                'used_today' => $slotSummary['used_today'],
                'remaining_today' => $slotSummary['remaining_today'],
                'is_cooldown_locked' => $slotSummary['is_cooldown_locked'],
                'is_locked' => $slotSummary['is_locked'],
                'reset_hours' => $slotSummary['reset_hours'],
                'next_unlock_at' => $slotSummary['next_unlock_at'],
                'unlock_in_seconds' => $slotSummary['unlock_in_seconds'],
                'per_task_reward' => $slotSummary['per_task_reward'],
                'daily_earning_amount' => $slotSummary['daily_earning_amount'],
            ],
            'tasks' => $tasks,
        ]);
    }

    public function show(Request $request, Task $task): JsonResponse
    {
        $user = $request->user();
        $slotSummary = $this->allocationService->getDailySlotSummary($user);
        $sub = $slotSummary['subscription'];

        $isFreeTrialAllowed = ! ($slotSummary['has_active_subscription'] ?? false) && (($slotSummary['free_trial_remaining'] ?? 0) > 0);
        if (! $isFreeTrialAllowed && $task->subscription_plan_id !== null && ! in_array((int) $task->subscription_plan_id, $slotSummary['active_plan_ids'] ?? [], true)) {
            return response()->json(['message' => 'This task belongs to another subscription package.'], 403);
        }

        $allocation = TaskAllocation::where('user_id', $user->id)
            ->where('task_id', $task->id)
            ->whereDate('allocation_date', today())
            ->first();

        $dynamicReward = $sub ? $this->taskService->calculateRewardForUser($task, $sub) : (float) $task->reward_amount;

        return response()->json([
            'task' => [
                'id' => $task->id,
                'title' => $task->title,
                'category' => $task->category?->name,
                'description' => $task->description,
                'instructions' => $task->instructions,
                'reference_url' => $task->reference_url,
                'image_url' => $task->image ? (str_starts_with($task->image, 'uploads/') ? asset($task->image) : asset('storage/'.$task->image)) : null,
                'reward_amount' => $dynamicReward,
                'required_evidence_type' => $task->required_evidence_type,
                'required_stay_seconds' => $task->required_stay_seconds,
                'requires_ad_click' => (bool) $task->requires_ad_click,
                'ad_title' => $task->ad_title,
                'ad_url' => $task->ad_url,
                'platform_type' => $task->platform_type ?? 'general',
                'allow_multiple_evidence' => $task->allow_multiple_evidence,
                'max_evidence_size_kb' => $task->max_evidence_size_kb,
                'estimated_completion_minutes' => $task->estimated_completion_minutes,
                'verification_method' => $task->verification_method,
                'expiration_date' => $task->expiration_date?->toIso8601String(),
            ],
            'allocation' => $allocation ? [
                'id' => $allocation->id,
                'status' => $allocation->status,
                'started_at' => $allocation->started_at?->toIso8601String(),
                'action_opened_at' => $allocation->action_opened_at?->toIso8601String(),
                'ad_clicked_at' => $allocation->ad_clicked_at?->toIso8601String(),
                'detected_platform' => $allocation->detected_platform,
                'visit_token' => $allocation->visit_token,
            ] : null,
        ]);
    }

    public function start(Request $request, Task $task): JsonResponse
    {
        try {
            $allocation = $this->allocationService->startTask($request->user(), $task);

            return response()->json([
                'message' => 'Task session started.',
                'allocation' => [
                    'id' => $allocation->id,
                    'status' => $allocation->status,
                    'started_at' => $allocation->started_at?->toIso8601String(),
                    'visit_token' => $allocation->visit_token,
                    'required_stay_seconds' => $task->required_stay_seconds,
                ],
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function adClick(Request $request, Task $task): JsonResponse
    {
        try {
            $allocation = $this->allocationService->recordAdClick($request->user(), $task);

            return response()->json([
                'message' => 'Sponsored Ad click verified!',
                'allocation' => [
                    'id' => $allocation->id,
                    'ad_clicked_at' => $allocation->ad_clicked_at?->toIso8601String(),
                ],
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function submit(Request $request, Task $task): JsonResponse
    {
        $request->validate([
            'user_notes' => ['nullable', 'string', 'max:1000'],
            'visit_token' => ['nullable', 'string', 'max:100'],
            'evidences' => ['nullable', 'array'],
            'evidences.*' => ['file'],
            'evidence' => ['nullable', 'file'],
        ]);

        $files = [];
        if ($request->hasFile('evidences')) {
            $files = $request->file('evidences');
        } elseif ($request->hasFile('evidence')) {
            $files = [$request->file('evidence')];
        }

        try {
            $submission = $this->submissionService->submitTask(
                $request->user(),
                $task,
                $files,
                $request->input('user_notes'),
                $request->input('visit_token')
            );

            return response()->json([
                'message' => $submission->status === 'approved'
                    ? 'Task verified and reward credited to your wallet!'
                    : 'Task submitted successfully for Admin review.',
                'submission' => $submission,
            ], 201);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function resubmit(Request $request, TaskSubmission $submission): JsonResponse
    {
        $request->validate([
            'user_notes' => ['nullable', 'string', 'max:1000'],
            'evidences' => ['nullable', 'array'],
            'evidences.*' => ['file'],
            'evidence' => ['nullable', 'file'],
        ]);

        $files = [];
        if ($request->hasFile('evidences')) {
            $files = $request->file('evidences');
        } elseif ($request->hasFile('evidence')) {
            $files = [$request->file('evidence')];
        }

        try {
            $updated = $this->submissionService->resubmit(
                $request->user(),
                $submission,
                $files,
                $request->input('user_notes')
            );

            return response()->json([
                'message' => 'Evidence resubmitted for Admin review.',
                'submission' => $updated,
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function mySubmissions(Request $request): JsonResponse
    {
        $submissions = TaskSubmission::with(['task.category', 'evidences'])
            ->where('user_id', $request->user()->id)
            ->latest('submitted_at')
            ->get()
            ->map(fn (TaskSubmission $sub) => [
                'id' => $sub->id,
                'submission_code' => $sub->submission_code,
                'task_id' => $sub->task_id,
                'task_title' => $sub->task?->title,
                'category' => $sub->task?->category?->name,
                'status' => $sub->status,
                'requested_reward' => (float) $sub->requested_reward,
                'approved_reward' => $sub->approved_reward !== null ? (float) $sub->approved_reward : null,
                'reward_credited' => $sub->reward_credited,
                'rejection_reason' => $sub->rejection_reason,
                'submitted_at' => $sub->submitted_at?->toIso8601String(),
                'reviewed_at' => $sub->reviewed_at?->toIso8601String(),
                'evidences' => $sub->evidences->map(fn ($e) => [
                    'id' => $e->id,
                    'url' => $e->file_url,
                    'original_name' => $e->original_name,
                    'evidence_type' => $e->evidence_type,
                ]),
            ]);

        return response()->json(['submissions' => $submissions]);
    }
}
