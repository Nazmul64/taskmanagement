<?php

namespace App\Modules\Subscription\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SubscriptionPlan extends Model
{
    use SoftDeletes;

    protected $table = 'subscription_plans';

    protected $fillable = [
        'name',
        'slug',
        'image',
        'description',
        'facebook_url',
        'youtube_url',
        'website_url',
        'has_website_visit',
        'website_visit_timer_seconds',
        'ad_title',
        'ad_url',
        'price_bdt',
        'profit_percentage',
        'duration_value',
        'duration_unit',
        'daily_task_limit',
        'per_task_reward',
        'task_reset_hours',
        'total_task_limit',
        'task_reward_config',
        'max_daily_reward',
        'min_withdrawal_eligibility',
        'status',
        'display_order',
    ];

    protected function casts(): array
    {
        return [
            'price_bdt' => 'decimal:2',
            'profit_percentage' => 'decimal:2',
            'has_website_visit' => 'boolean',
            'website_visit_timer_seconds' => 'integer',
            'duration_value' => 'integer',
            'daily_task_limit' => 'integer',
            'per_task_reward' => 'decimal:2',
            'task_reset_hours' => 'integer',
            'total_task_limit' => 'integer',
            'task_reward_config' => 'array',
            'max_daily_reward' => 'decimal:2',
            'min_withdrawal_eligibility' => 'decimal:2',
            'display_order' => 'integer',
        ];
    }

    public function features(): HasMany
    {
        return $this->hasMany(SubscriptionPlanFeature::class)->orderBy('sort_order');
    }

    public function userSubscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    public function calculateExpirationFrom(CarbonInterface $startDate): CarbonInterface
    {
        $date = $startDate->copy();

        return match ($this->duration_unit) {
            'days' => $date->addDays($this->duration_value),
            'months' => $date->addMonths($this->duration_value),
            'years' => $date->addYears($this->duration_value),
            default => $date->addDays($this->duration_value),
        };
    }

    protected static function booted(): void
    {
        $clear = fn () => \Illuminate\Support\Facades\Cache::forget('api_active_plans_raw');
        static::saved($clear);
        static::deleted($clear);
    }

    public function getDurationLabelAttribute(): string
    {
        $unit = $this->duration_value === 1
            ? rtrim($this->duration_unit, 's')
            : $this->duration_unit;

        return $this->duration_value.' '.ucfirst($unit);
    }

    public function getProfitAmountAttribute(): float
    {
        return round(((float) $this->price_bdt) * ((float) $this->profit_percentage) / 100, 2);
    }

    public function getTotalReturnAmountAttribute(): float
    {
        return round(((float) $this->price_bdt) + $this->profit_amount, 2);
    }

    public function getDailyEarningAmountAttribute(): ?float
    {
        if ($this->per_task_reward === null || (float) $this->per_task_reward <= 0) {
            return null;
        }

        return round(((int) $this->daily_task_limit) * ((float) $this->per_task_reward), 2);
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image) {
            return null;
        }

        if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
            return $this->image;
        }

        if (str_starts_with($this->image, 'uploads/')) {
            return asset($this->image);
        }

        return asset('storage/'.$this->image);
    }

    public function hasTransactions(): bool
    {
        return $this->userSubscriptions()->withTrashed()->exists()
            || $this->payments()->exists();
    }
}
