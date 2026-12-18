<?php

namespace App\Modules\Task\Models;

use App\Models\User;
use App\Modules\Subscription\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use SoftDeletes;

    protected $table = 'tasks';

    protected $fillable = [
        'task_category_id',
        'subcategory_name',
        'subscription_plan_id',
        'platform_type',
        'location_type',
        'target_countries',
        'title',
        'description',
        'instructions',
        'reference_url',
        'image',
        'reward_amount',
        'required_evidence_type',
        'proof_requirements',
        'required_stay_seconds',
        'requires_ad_click',
        'ad_title',
        'ad_url',
        'allow_multiple_evidence',
        'max_evidence_size_kb',
        'max_submissions',
        'worker_limit',
        'total_budget',
        'daily_availability',
        'start_date',
        'expiration_date',
        'estimated_completion_minutes',
        'verification_method',
        'status',
        'approval_status',
        'admin_rejection_reason',
        'display_order',
        'created_by',
        'posted_by_role',
        'client_user_id',
    ];

    protected function casts(): array
    {
        return [
            'reward_amount' => 'decimal:2',
            'total_budget' => 'decimal:2',
            'target_countries' => 'array',
            'proof_requirements' => 'array',
            'required_stay_seconds' => 'integer',
            'requires_ad_click' => 'boolean',
            'allow_multiple_evidence' => 'boolean',
            'max_evidence_size_kb' => 'integer',
            'max_submissions' => 'integer',
            'worker_limit' => 'integer',
            'daily_availability' => 'integer',
            'start_date' => 'datetime',
            'expiration_date' => 'datetime',
            'estimated_completion_minutes' => 'integer',
            'display_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TaskCategory::class, 'task_category_id')->withTrashed();
    }

    public function subscriptionPlan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_user_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(TaskAllocation::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(TaskSubmission::class);
    }

    public function isCurrentlyAvailable(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($this->start_date && $this->start_date->isFuture()) {
            return false;
        }

        if ($this->expiration_date && $this->expiration_date->isPast()) {
            return false;
        }

        return true;
    }
}
