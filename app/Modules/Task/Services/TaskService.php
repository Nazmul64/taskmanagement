<?php

namespace App\Modules\Task\Services;

use App\Modules\Audit\Services\AdminAuditService;
use App\Modules\Subscription\Models\UserSubscription;
use App\Modules\Task\Models\Task;
use App\Modules\Task\Models\TaskCategory;
use App\Modules\Task\Models\TaskRewardRule;
use App\Modules\Task\Models\TaskSubmission;
use Illuminate\Support\Str;

class TaskService
{
    public function __construct(
        private readonly AdminAuditService $auditService
    ) {}

    public function createCategory(array $data): TaskCategory
    {
        $data['slug'] = $this->uniqueCategorySlug($data['name']);
        $category = TaskCategory::create($data);

        $this->auditService->log(
            'task',
            'create_category',
            "Created task category '{$category->name}'",
            $category,
            null,
            $category->toArray()
        );

        return $category;
    }

    public function updateCategory(TaskCategory $category, array $data): TaskCategory
    {
        $old = $category->toArray();
        if (isset($data['name']) && $data['name'] !== $category->name) {
            $data['slug'] = $this->uniqueCategorySlug($data['name'], $category->id);
        }
        $category->update($data);

        $this->auditService->log(
            'task',
            'update_category',
            "Updated task category '{$category->name}'",
            $category,
            $old,
            $category->fresh()->toArray()
        );

        return $category;
    }

    public function createTask(array $data, ?int $adminId = null): Task
    {
        $data['created_by'] = $adminId;
        $task = Task::create($data);

        $this->auditService->log(
            'task',
            'create_task',
            "Created task '{$task->title}' (Reward: {$task->reward_amount} BDT)",
            $task,
            null,
            $task->toArray(),
            $adminId
        );

        return $task->load('category');
    }

    public function updateTask(Task $task, array $data): Task
    {
        $old = $task->toArray();
        $task->update($data);

        $this->auditService->log(
            'task',
            'update_task',
            "Updated task '{$task->title}'",
            $task,
            $old,
            $task->fresh()->toArray()
        );

        return $task->load('category');
    }

    public function deleteTask(Task $task): void
    {
        $old = $task->toArray();
        $task->delete();

        $this->auditService->log(
            'task',
            'delete_task',
            "Soft-deleted task '{$task->title}'",
            $task,
            $old,
            null
        );
    }

    /**
     * Backend is the single source of truth for reward calculation.
     */
    public function calculateRewardForUser(Task $task, UserSubscription $subscription): float
    {
        // Client-posted jobs ALWAYS pay the exact per-task payment set by the Client!
        if ($task->posted_by_role === 'client') {
            return round(max(0, (float) $task->reward_amount), 2);
        }

        $plan = $subscription->plan;
        // If Admin configured a fixed per-task reward for this Subscription Package (e.g. ৳200/task × 10 tasks = ৳2,000), use it
        if ($plan && $plan->per_task_reward !== null && (float) $plan->per_task_reward > 0) {
            return round((float) $plan->per_task_reward, 2);
        }

        $reward = (float) $task->reward_amount;

        // Check specific reward rules (most specific first)
        $rule = TaskRewardRule::where('is_active', true)
            ->where(function ($q) use ($plan) {
                $q->whereNull('subscription_plan_id')->orWhere('subscription_plan_id', $plan->id);
            })
            ->where(function ($q) use ($task) {
                $q->whereNull('task_id')->orWhere('task_id', $task->id);
            })
            ->where(function ($q) use ($task) {
                $q->whereNull('task_category_id')->orWhere('task_category_id', $task->task_category_id);
            })
            ->orderByRaw('CASE WHEN task_id IS NOT NULL THEN 1 WHEN task_category_id IS NOT NULL THEN 2 ELSE 3 END')
            ->first();

        if ($rule) {
            $reward = match ($rule->reward_type) {
                'fixed' => (float) $rule->reward_value,
                'multiplier' => round($reward * (float) $rule->reward_value, 2),
                'bonus' => round($reward + (float) $rule->reward_value, 2),
                default => $reward,
            };
        }

        // Enforce plan max_daily_reward cap if configured
        if ($plan->max_daily_reward !== null && (float) $plan->max_daily_reward > 0) {
            $earnedToday = (float) TaskSubmission::where('user_id', $subscription->user_id)
                ->whereDate('submitted_at', today())
                ->whereIn('status', ['pending', 'under_review', 'approved'])
                ->sum('requested_reward');

            $remainingCap = max(0, (float) $plan->max_daily_reward - $earnedToday);
            $reward = min($reward, $remainingCap);
        }

        return round(max(0, $reward), 2);
    }

    private function uniqueCategorySlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 1;

        while (TaskCategory::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
