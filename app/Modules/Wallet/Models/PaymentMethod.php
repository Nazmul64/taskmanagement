<?php

namespace App\Modules\Wallet\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    protected $table = 'payment_methods';

    protected $fillable = [
        'name',
        'code',
        'account_number',
        'account_type',
        'instructions',
        'supports_deposit',
        'supports_withdrawal',
        'withdrawal_commission_percent',
        'is_active',
        'display_order',
    ];

    protected function casts(): array
    {
        return [
            'supports_deposit' => 'boolean',
            'supports_withdrawal' => 'boolean',
            'withdrawal_commission_percent' => 'decimal:2',
            'is_active' => 'boolean',
            'display_order' => 'integer',
        ];
    }
}
