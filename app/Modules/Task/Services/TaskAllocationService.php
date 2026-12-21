<?php

namespace App\Modules\Task\Services;

use App\Models\User;
use App\Modules\Subscription\Models\UserSubscription;
use App\Modules\Subscription\Services\SubscriptionEngineService;
use App\Modules\Task\Models\Task;
use App\Modules\Task\Models\TaskAllocation;
use App\Modules\Task\Models\TaskSubmission;
use Illuminate\Support\Str;
use RuntimeException;

class TaskAllocationService
{
    public const FREE_TRIAL_TASK_LIMIT = 3;

    public function __construct(
        private readonly SubscriptionEngineService $subscriptionEngine
    ) {}

    public function detectPlatform(?string $url): string
    {
        if (! $url) {
            return 'website';
        }

        $lower = strtolower($url);
        if (str_contains($lower, 'youtube.com') || str_contains($lower, 'youtu.be')) {
            return 'youtube';
        }
        if (str_contains($lower, 'facebook.com') || str_contains($lower, 'fb.com') || str_contains($lower, 'fb.watch')) {
            return 'facebook';
        }

        return 'website';
    }

    public function getFreeTrialUsedCount(User $user): int
    {
        return TaskSubmission::where('user_id', $user->id)
            ->where('is_free_trial', true)
            ->whereIn('status', ['pending', 'under_review', 'approved', 'resubmission_required'])
            ->count();
    }

    public function getDailySlotSummary(User $user): array
    {
        $activeSubs = $this->subscriptionEngine->getActiveValidSubscriptions($user);
        $subscription = $activeSubs->first();
        $freeUsed = $this->getFreeTrialUsedCount($user);
        $freeRemaining = max(0, self::FREE_TRIAL_TASK_LIMIT - $freeUsed);

        if ($activeSubs->isEmpty()) {
            $freeTaskIds = TaskSubmission::where('user_id', $user->id)
                ->where('is_free_trial', true)
                ->whereIn('status', ['pending', 'under_review', 'approved', 'resubmission_required'])
                ->pluck('task_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            return [
                'has_active_subscription' => false,
                'is_free_trial_mode' => true,
                'free_trial_limit' => self::FREE_TRIAL_TASK_LIMIT,
                'free_trial_used' => $freeUsed,
                'free_trial_remaining' => $freeRemaining,
                'daily_limit' => self::FREE_TRIAL_TASK_LIMIT,
                'used_today' => $freeUsed,
                'remaining_today' => $freeRemaining,
                'total_limit' => self::FREE_TRIAL_TASK_LIMIT,
                'total_used' => $freeUsed,
                'is_cooldown_locked' => false,
                'is_locked' => $freeRemaining <= 0,
                'reset_hours' => 0,
                'next_unlock_at' => null,
                'unlock_in_seconds' => 0,
                'per_task_reward' => null,
                'daily_earning_amount' => null,
                'cycle_submitted_task_ids' => $freeTaskIds,
                'active_plan_ids' => [],
                'active_subscriptions_count' => 0,
                'active_package_names' => [],
                'subscription' => null,
                'subscriptions' => $activeSubs,
            ];
        }

        // Combined daily task limit across ALL active subscriptions the user has purchased
        $dailyLimit = max(1, (int) $activeSubs->sum(fn ($s) => (int) ($s->plan?->daily_task_limit ?? 0)));
        $resetHours = max(1, (int) ($activeSubs->min(fn ($s) => (int) ($s->plan?->task_reset_hours ?? 12)) ?: 12));
        $activePlanIds = $activeSubs->pluck('subscription_plan_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
        $activePackageNames = $activeSubs->map(fn ($s) => $s->plan?->name)->filter()->unique()->values()->all();

        $allHaveTotalLimit = $activeSubs->every(fn ($s) => $s->plan?->total_task_limit !== null);
        $combinedTotalLimit = $allHaveTotalLimit
            ? (int) $activeSubs->sum(fn ($s) => (int) $s->plan->total_task_limit)
            : null;

        $subs = TaskSubmission::where('user_id', $user->id)
            ->where('is_free_trial', false)
            ->whereIn('status', ['pending', 'under_review', 'approved', 'resubmission_required'])
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->get(['id', 'task_id', 'submitted_at', 'created_at']);

        $totalUsed = $subs->count();
        $now = now();
        $batchCount = 0;
        $batchTaskIds = [];
        $isCooldownLocked = false;
        $nextUnlockAt = null;
        $previousUnlockBoundary = null;

        foreach ($subs as $s) {
            $ts = $s->submitted_at ?? $s->created_at;
            if (! $ts) {
                continue;
            }
            if ($previousUnlockBoundary !== null && $ts->lt($previousUnlockBoundary)) {
                continue;
            }
            if ($previousUnlockBoundary !== null && $ts->gte($previousUnlockBoundary)) {
                $previousUnlockBoundary = null;
            }

            $batchCount++;
            $batchTaskIds[] = (int) $s->task_id;

            if ($batchCount >= $dailyLimit) {
                $unlockAt = $ts->copy()->addHours($resetHours);
                if ($now->lt($unlockAt)) {
                    $isCooldownLocked = true;
                    $nextUnlockAt = $unlockAt;
                    break;
                }
                // Cooldown elapsed: reset cycle cleanly for the next batch
                $previousUnlockBoundary = $unlockAt;
                $batchCount = 0;
                $batchTaskIds = [];
            }
        }

        $usedInCycle = $isCooldownLocked ? $dailyLimit : $batchCount;
        $remainingInCycle = $isCooldownLocked ? 0 : max(0, $dailyLimit - $batchCount);
        $unlockInSeconds = ($isCooldownLocked && $nextUnlockAt)
            ? max(0, (int) $now->diffInSeconds($nextUnlockAt, false))
            : 0;

        $totalLimitReached = $combinedTotalLimit !== null && $totalUsed >= $combinedTotalLimit;
        if ($totalLimitReached) {
            $remainingInCycle = 0;
        }

        $plan = $subscription->plan;

        return [
            'has_active_subscription' => true,
            'is_free_trial_mode' => false,
            'free_trial_limit' => self::FREE_TRIAL_TASK_LIMIT,
            'free_trial_used' => $freeUsed,
            'free_trial_remaining' => $freeRemaining,
            'daily_limit' => $dailyLimit,
            'used_today' => $usedInCycle,
            'remaining_today' => $remainingInCycle,
            'total_limit' => $combinedTotalLimit,
            'total_used' => $totalUsed,
            'is_cooldown_locked' => $isCooldownLocked,
            'is_locked' => $isCooldownLocked || $totalLimitReached,
            'reset_hours' => $resetHours,
            'next_unlock_at' => $nextUnlockAt?->toIso8601String(),
            'unlock_in_seconds' => $unlockInSeconds,
            'per_task_reward' => $plan->per_task_reward !== null ? (float) $plan->per_task_reward : null,
            'daily_earning_amount' => $plan->daily_earning_amount,
            'cycle_submitted_task_ids' => array_values(array_unique($batchTaskIds)),
            'active_plan_ids' => $activePlanIds,
            'active_subscriptions_count' => $activeSubs->count(),
            'active_package_names' => $activePackageNames,
            'subscription' => $subscription,
            'subscriptions' => $activeSubs,
        ];
    }

    /**
     * Validates that the user can claim the given task.
     * Returns the active UserSubscription, or null if the user is using one of their 3 Free Trial slots.
     */
    public function assertCanClaimTask(User $user, Task $task): ?UserSubscription
    {
        $summary = $this->getDailySlotSummary($user);

        if (! $summary['has_active_subscription']) {
            if ($summary['free_trial_remaining'] <= 0) {
                throw new RuntimeException('You have used all 3 free trial tasks. Please purchase a subscription package to continue working and unlock withdrawals.');
            }
        } else {
            if ($summary['is_cooldown_locked']) {
                $secs = (int) $summary['unlock_in_seconds'];
                $hrs = intdiv($secs, 3600);
                $mins = intdiv($secs % 3600, 60);
                $remSecs = $secs % 60;
                $countdown = sprintf('%02dh %02dm %02ds', $hrs, $mins, $remSecs);
                throw new RuntimeException("You have completed all {$summary['daily_limit']} tasks for this cycle. Next tasks will unlock in {$countdown} (after {$summary['reset_hours']} hours).");
            }

            if ($summary['total_limit'] !== null && $summary['total_used'] >= $summary['total_limit']) {
                throw new RuntimeException('Total task limit for your current subscription package has been reached.');
            }

            if ($summary['remaining_today'] <= 0) {
                throw new RuntimeException("Daily task limit ({$summary['daily_limit']}) reached. Slots will unlock after {$summary['reset_hours']} hours.");
            }
        }

        if (! $task->isCurrentlyAvailable()) {
            throw new RuntimeException('This task is currently unavailable or expired.');
        }

        // Mandatory package isolation: tasks bound to a specific subscription plan require user to own that active plan
        if ($task->subscription_plan_id !== null) {
            $activePlanIds = $summary['active_plan_ids'] ?? [];
            if (! $summary['has_active_subscription'] || ! in_array((int) $task->subscription_plan_id, $activePlanIds, true)) {
                throw new RuntimeException('This task belongs to another subscription package and is not available on your current plan(s).');
            }
        }

        // Prevent duplicate submission for a task the user has already completed
        $alreadyDone = TaskSubmission::where('user_id', $user->id)
            ->where('task_id', $task->id)
            ->whereIn('status', ['pending', 'under_review', 'approved', 'resubmission_required'])
            ->exists();
        if ($alreadyDone) {
            throw new RuntimeException('আপনি এই টাস্কটি অলরেডি কমপ্লিট করে ফেলেছেন। You have already completed this task. Please choose another available task.');
        }

        if ($task->max_submissions !== null) {
            $totalTaskSubs = TaskSubmission::where('task_id', $task->id)
                ->whereIn('status', ['pending', 'under_review', 'approved'])
                ->count();
            if ($totalTaskSubs >= $task->max_submissions) {
                throw new RuntimeException('This task has reached its maximum total submissions.');
            }
        }

        if ($task->daily_availability !== null) {
            $todayTaskSubs = TaskSubmission::where('task_id', $task->id)
                ->whereDate('submitted_at', today())
                ->whereIn('status', ['pending', 'under_review', 'approved'])
                ->count();
            if ($todayTaskSubs >= $task->daily_availability) {
                throw new RuntimeException('This task has reached its daily availability limit.');
            }
        }

        return $summary['subscription'];
    }

    /**
     * Starts a task session & records action detection (Facebook follow, YouTube subscribe/watch, website visit).
     */
    public function startTask(User $user, Task $task): TaskAllocation
    {
        $subscription = $this->assertCanClaimTask($user, $task);
        $platform = $this->detectPlatform($task->reference_url);

        $allocation = TaskAllocation::firstOrCreate(
            [
                'user_id' => $user->id,
                'task_id' => $task->id,
                'allocation_date' => today()->toDateString(),
            ],
            [
                'user_subscription_id' => $subscription?->id,
                'is_free_trial' => $subscription === null,
                'status' => 'started',
                'started_at' => now(),
                'action_opened_at' => now(),
                'detected_platform' => $platform,
                'visit_token' => Str::random(40),
            ]
        );

        $updates = [];
        if (in_array($allocation->status, ['submitted', 'completed'], true)) {
            // Fresh 12-hour cycle on same calendar day: reset session timer cleanly
            $updates['status'] = 'started';
            $updates['started_at'] = now();
            $updates['action_opened_at'] = now();
            $updates['ad_clicked_at'] = null;
            $updates['completed_timer_at'] = null;
            $updates['actual_stay_seconds'] = 0;
            $updates['visit_token'] = Str::random(40);
        } else {
            if (! $allocation->started_at) {
                $updates['status'] = 'started';
                $updates['started_at'] = now();
                $updates['visit_token'] = $allocation->visit_token ?: Str::random(40);
            }
            if (! $allocation->action_opened_at) {
                $updates['action_opened_at'] = now();
            }
            if (! $allocation->detected_platform) {
                $updates['detected_platform'] = $platform;
            }
        }

        if (! empty($updates)) {
            $allocation->update($updates);
        }

        return $allocation->fresh();
    }

    /**
     * Records that the user clicked the post-timer Sponsored Ad for this task.
     */
    public function recordAdClick(User $user, Task $task): TaskAllocation
    {
        $allocation = TaskAllocation::where('user_id', $user->id)
            ->where('task_id', $task->id)
            ->whereDate('allocation_date', today())
            ->first();

        if (! $allocation || ! $allocation->started_at) {
            throw new RuntimeException('Please start the website visit timer first.');
        }

        if ($task->required_stay_seconds > 0) {
            $elapsed = (int) $allocation->started_at->diffInSeconds(now());
            if ($elapsed < $task->required_stay_seconds) {
                $remaining = $task->required_stay_seconds - $elapsed;
                throw new RuntimeException("Please wait {$remaining} more seconds for the timer to finish before clicking the Ad.");
            }
        }

        $allocation->update([
            'ad_clicked_at' => now(),
            'completed_timer_at' => $allocation->completed_timer_at ?: now(),
        ]);

        return $allocation->fresh();
    }
}
