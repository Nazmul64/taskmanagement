<?php

namespace App\Modules\Subscription\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserSubscription extends Model
{
    use SoftDeletes;

    protected $table = 'user_subscriptions';

    protected $fillable = [
        'subscription_code',
        'user_id',
        'subscription_plan_id',
        'purchase_amount',
        'activation_date',
        'expiration_date',
        'status',
        'is_free_grant',
        'granted_by_admin_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'purchase_amount' => 'decimal:2',
            'activation_date' => 'datetime',
            'expiration_date' => 'datetime',
            'is_free_grant' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id')->withTrashed();
    }

    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by_admin_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    public function history(): HasMany
    {
        return $this->hasMany(SubscriptionHistory::class)->latest();
    }

    public function getRemainingDaysAttribute(): int
    {
        if (! $this->expiration_date || $this->status !== 'active') {
            return 0;
        }

        if ($this->expiration_date->isPast()) {
            return 0;
        }

        return (int) max(0, ceil(now()->diffInHours($this->expiration_date, false) / 24));
    }

    public function isCurrentlyValid(): bool
    {
        return $this->status === 'active'
            && $this->expiration_date !== null
            && $this->expiration_date->isFuture();
    }
}
