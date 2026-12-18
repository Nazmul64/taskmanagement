<?php

namespace App\Modules\Task\Models;

use App\Models\User;
use App\Modules\Subscription\Models\UserSubscription;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskAllocation extends Model
{
    protected $table = 'task_allocations';

    protected $fillable = [
        'user_id',
        'task_id',
        'user_subscription_id',
        'is_free_trial',
        'allocation_date',
        'status',
        'started_at',
        'action_opened_at',
        'detected_platform',
        'completed_timer_at',
        'ad_clicked_at',
        'actual_stay_seconds',
        'visit_token',
    ];

    protected function casts(): array
    {
        return [
            'is_free_trial' => 'boolean',
            'allocation_date' => 'date',
            'started_at' => 'datetime',
            'action_opened_at' => 'datetime',
            'completed_timer_at' => 'datetime',
            'ad_clicked_at' => 'datetime',
            'actual_stay_seconds' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class)->withTrashed();
    }

    public function userSubscription(): BelongsTo
    {
        return $this->belongsTo(UserSubscription::class);
    }
}
