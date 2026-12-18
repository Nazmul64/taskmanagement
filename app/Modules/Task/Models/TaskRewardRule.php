<?php

namespace App\Modules\Task\Models;

use App\Modules\Subscription\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskRewardRule extends Model
{
    protected $table = 'task_reward_rules';

    protected $fillable = [
        'subscription_plan_id',
        'task_category_id',
        'task_id',
        'reward_type',
        'reward_value',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'reward_value' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TaskCategory::class, 'task_category_id');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }
}
