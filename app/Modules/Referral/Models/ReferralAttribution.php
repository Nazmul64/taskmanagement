<?php

namespace App\Modules\Referral\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralAttribution extends Model
{
    protected $table = 'referral_attributions';

    protected $fillable = [
        'visitor_token',
        'referral_code',
        'referrer_user_id',
        'ip_address',
        'user_agent',
        'expires_at',
        'converted_at',
        'converted_user_id',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'converted_at' => 'datetime',
        ];
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_user_id');
    }
}
