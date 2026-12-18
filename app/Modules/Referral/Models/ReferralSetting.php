<?php

namespace App\Modules\Referral\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class ReferralSetting extends Model
{
    protected $table = 'referral_settings';

    protected $fillable = [
        'is_enabled',
        'max_active_levels',
        'attribution_validity_days',
        'auto_approve_commissions',
        'commission_hold_days',
        'package_wise_commission_enabled',
        'max_total_commission_percent',
        'min_referral_withdrawal',
        'max_referral_withdrawal',
        'referral_withdrawal_fee_percent',
        'daily_withdrawal_limit',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'max_active_levels' => 'integer',
            'attribution_validity_days' => 'integer',
            'auto_approve_commissions' => 'boolean',
            'commission_hold_days' => 'integer',
            'package_wise_commission_enabled' => 'boolean',
            'max_total_commission_percent' => 'decimal:2',
            'min_referral_withdrawal' => 'decimal:2',
            'max_referral_withdrawal' => 'decimal:2',
            'referral_withdrawal_fee_percent' => 'decimal:2',
            'daily_withdrawal_limit' => 'integer',
        ];
    }

    public static function current(): self
    {
        if (! Schema::hasTable('referral_settings')) {
            return new self([
                'is_enabled' => true,
                'max_active_levels' => 3,
                'attribution_validity_days' => 30,
                'auto_approve_commissions' => false,
                'commission_hold_days' => 0,
                'package_wise_commission_enabled' => true,
                'max_total_commission_percent' => 30.00,
                'min_referral_withdrawal' => 200.00,
                'max_referral_withdrawal' => 50000.00,
                'referral_withdrawal_fee_percent' => 5.00,
                'daily_withdrawal_limit' => 3,
            ]);
        }

        return self::first() ?? self::create([
            'is_enabled' => true,
            'max_active_levels' => 3,
            'attribution_validity_days' => 30,
            'auto_approve_commissions' => false,
            'commission_hold_days' => 0,
            'package_wise_commission_enabled' => true,
            'max_total_commission_percent' => 30.00,
            'min_referral_withdrawal' => 200.00,
            'max_referral_withdrawal' => 50000.00,
            'referral_withdrawal_fee_percent' => 5.00,
            'daily_withdrawal_limit' => 3,
        ]);
    }
}
