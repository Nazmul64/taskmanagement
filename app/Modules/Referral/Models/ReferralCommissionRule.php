<?php

namespace App\Modules\Referral\Models;

use App\Modules\Subscription\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralCommissionRule extends Model
{
    protected $table = 'referral_commission_rules';

    protected $fillable = [
        'subscription_plan_id',
        'level_number',
        'commission_type',
        'commission_value',
        'min_purchase_amount',
        'max_commission_amount',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'level_number' => 'integer',
            'commission_value' => 'decimal:2',
            'min_purchase_amount' => 'decimal:2',
            'max_commission_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }
}
