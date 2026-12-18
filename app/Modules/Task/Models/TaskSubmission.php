<?php

namespace App\Modules\Task\Models;

use App\Models\User;
use App\Modules\Subscription\Models\UserSubscription;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TaskSubmission extends Model
{
    use SoftDeletes;

    protected $table = 'task_submissions';

    protected $fillable = [
        'submission_code',
        'user_id',
        'task_id',
        'user_subscription_id',
        'is_free_trial',
        'task_allocation_id',
        'status',
        'requested_reward',
        'approved_reward',
        'reward_credited',
        'reward_credited_at',
        'action_verified',
        'actual_stay_seconds',
        'verification_meta',
        'user_notes',
        'rejection_reason',
        'submitted_at',
        'reviewed_at',
        'reviewed_by',
    ];

    protected function casts(): array
    {
        return [
            'is_free_trial' => 'boolean',
            'requested_reward' => 'decimal:2',
            'approved_reward' => 'decimal:2',
            'reward_credited' => 'boolean',
            'reward_credited_at' => 'datetime',
            'action_verified' => 'boolean',
            'actual_stay_seconds' => 'integer',
            'verification_meta' => 'array',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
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

    public function allocation(): BelongsTo
    {
        return $this->belongsTo(TaskAllocation::class, 'task_allocation_id');
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(TaskSubmissionEvidence::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(TaskReview::class)->latest();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
