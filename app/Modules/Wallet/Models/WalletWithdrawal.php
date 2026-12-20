<?php

namespace App\Modules\Wallet\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletWithdrawal extends Model
{
    protected $table = 'wallet_withdrawals';

    protected $fillable = [
        'withdrawal_code',
        'user_id',
        'payment_method_id',
        'payment_method_name',
        'account_number',
        'requested_amount',
        'currency',
        'input_amount',
        'exchange_rate',
        'commission_percent',
        'commission_amount',
        'net_payable_amount',
        'status',
        'admin_notes',
        'reviewed_at',
        'reviewed_by',
    ];

    protected function casts(): array
    {
        return [
            'requested_amount' => 'decimal:2',
            'input_amount' => 'decimal:4',
            'exchange_rate' => 'decimal:4',
            'commission_percent' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'net_payable_amount' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
