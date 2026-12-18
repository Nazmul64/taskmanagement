<?php

namespace App\Modules\Referral\Models;

use Illuminate\Database\Eloquent\Model;

class ReferralCommissionLevel extends Model
{
    protected $table = 'referral_commission_levels';

    protected $fillable = [
        'level_number',
        'level_name',
        'commission_type',
        'commission_value',
        'calculation_basis',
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
}
