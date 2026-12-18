<?php

namespace App\Modules\Referral\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralClickLog extends Model
{
    protected $table = 'referral_click_logs';

    protected $fillable = [
        'referral_code_id',
        'ip_address',
        'user_agent',
        'source',
    ];

    public function referralCode(): BelongsTo
    {
        return $this->belongsTo(ReferralCode::class);
    }
}
