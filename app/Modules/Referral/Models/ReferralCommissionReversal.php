<?php

namespace App\Modules\Referral\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralCommissionReversal extends Model
{
    protected $table = 'referral_commission_reversals';

    protected $fillable = [
        'referral_commission_id',
        'reversed_by',
        'reversed_amount',
        'reason',
        'wallet_deducted',
    ];

    protected function casts(): array
    {
        return [
            'reversed_amount' => 'decimal:2',
            'wallet_deducted' => 'boolean',
        ];
    }

    public function commission(): BelongsTo
    {
        return $this->belongsTo(ReferralCommission::class, 'referral_commission_id');
    }

    public function reversedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }
}
