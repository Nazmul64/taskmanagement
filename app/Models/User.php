<?php

namespace App\Models;

use App\Modules\Referral\Models\ReferralCode;
use App\Modules\Referral\Models\ReferralCommission;
use App\Modules\Referral\Models\ReferralRelationship;
use App\Modules\Subscription\Models\SubscriptionNotification;
use App\Modules\Subscription\Models\UserSubscription;
use App\Modules\Task\Models\TaskAllocation;
use App\Modules\Task\Models\TaskSubmission;
use App\Modules\Wallet\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'country',
        'currency',
        'avatar',
        'password',
        'role',
        'is_active',
        'kyc_status',
        'kyc_verified',
        'kyc_verified_at',
        'referral_suspended',
        'wallet_balance',
        'referral_balance',
        'client_locked_balance',
        'client_total_spent',
        'client_max_active_jobs',
        'referral_code',
        'referred_by_user_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'kyc_verified' => 'boolean',
            'kyc_verified_at' => 'datetime',
            'referral_suspended' => 'boolean',
            'wallet_balance' => 'decimal:2',
            'referral_balance' => 'decimal:2',
            'client_locked_balance' => 'decimal:2',
            'client_total_spent' => 'decimal:2',
            'client_max_active_jobs' => 'integer',
        ];
    }

    public function kycSubmissions(): HasMany
    {
        return $this->hasMany(KycSubmission::class)->latest();
    }

    public function getPreferredCurrencyAttribute(): string
    {
        $code = strtoupper(trim((string) ($this->currency ?: 'BDT')));

        return \App\Support\CurrencyHelper::isValidCode($code) ? $code : 'BDT';
    }

    public function formatMoney(float $bdtAmount): string
    {
        return SiteSetting::current()->formatMoney($bdtAmount, $this->preferred_currency);
    }

    public function getAvatarUrlAttribute(): ?string
    {
        if (! $this->avatar) {
            return null;
        }

        if (str_starts_with($this->avatar, 'http://') || str_starts_with($this->avatar, 'https://')) {
            return $this->avatar;
        }

        if (str_starts_with($this->avatar, 'uploads/')) {
            return asset($this->avatar);
        }

        return asset('storage/'.$this->avatar);
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'admin'], true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(UserSubscription::class)
            ->where('status', 'active')
            ->where('expiration_date', '>', now())
            ->latestOfMany('expiration_date');
    }

    public function taskAllocations(): HasMany
    {
        return $this->hasMany(TaskAllocation::class);
    }

    public function taskSubmissions(): HasMany
    {
        return $this->hasMany(TaskSubmission::class);
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function platformNotifications(): HasMany
    {
        return $this->hasMany(SubscriptionNotification::class);
    }

    public function referralCodeRecord(): HasOne
    {
        return $this->hasOne(ReferralCode::class);
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(self::class, 'referred_by_user_id');
    }

    public function directReferrals(): HasMany
    {
        return $this->hasMany(ReferralRelationship::class, 'parent_user_id');
    }

    public function referralCommissions(): HasMany
    {
        return $this->hasMany(ReferralCommission::class, 'beneficiary_user_id');
    }
}
