<?php

namespace App\Modules\Referral\Models;

use App\Models\User;
use App\Modules\Subscription\Models\SubscriptionPayment;
use App\Modules\Subscription\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReferralCommission extends Model
{
    protected $table = 'referral_commissions';

    protected $fillable = [
        'commission_code',
        'beneficiary_user_id',
        'referred_user_id',
        'subscription_payment_id',
        'subscription_plan_id',
        'level_number',
        'commission_type',
        'commission_rate',
        'purchase_amount',
        'commission_amount',
        'status',
        'credited_to_wallet',
        'approved_at',
        'approved_by',
        'rejection_reason',
        'rule_snapshot',
        'is_flagged_fraud',
        'fraud_reason',
    ];

    protected function casts(): array
    {
        return [
            'level_number' => 'integer',
            'commission_rate' => 'decimal:2',
            'purchase_amount' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'credited_to_wallet' => 'boolean',
            'approved_at' => 'datetime',
            'rule_snapshot' => 'array',
            'is_flagged_fraud' => 'boolean',
        ];
    }

    public function beneficiary(): BelongsTo
    {
        return $this->belongsTo(User::class, 'beneficiary_user_id');
    }

    public function referredUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_user_id');
    }

    public function subscriptionPayment(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPayment::class, 'subscription_payment_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function reversals(): HasMany
    {
        return $this->hasMany(ReferralCommissionReversal::class);
    }
}
