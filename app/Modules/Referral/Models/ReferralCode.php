<?php

namespace App\Modules\Referral\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReferralCode extends Model
{
    protected $table = 'referral_codes';

    protected $fillable = [
        'user_id',
        'code',
        'is_active',
        'total_clicks',
        'total_registrations',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'total_clicks' => 'integer',
            'total_registrations' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function clicks(): HasMany
    {
        return $this->hasMany(ReferralClickLog::class);
    }
}
