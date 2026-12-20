<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SiteSetting extends Model
{
    protected $table = 'site_settings';

    protected $fillable = [
        'app_name',
        'website_name',
        'website_tagline',
        'website_title',
        'app_logo',
        'website_logo',
        'website_favicon',
        'usdt_to_bdt_rate',
        'telegram_bot_token',
        'telegram_chat_id',
        'telegram_notify_enabled',
    ];

    protected function casts(): array
    {
        return [
            'usdt_to_bdt_rate' => 'decimal:4',
            'telegram_notify_enabled' => 'boolean',
        ];
    }

    public function getUsdtRateAttribute(): float
    {
        $rate = (float) ($this->usdt_to_bdt_rate ?? 120);

        return $rate > 0 ? $rate : 120.0;
    }

    public function convertFromBdt(float $bdtAmount, string $currency = 'BDT'): float
    {
        return \App\Support\CurrencyHelper::convertFromBdt($bdtAmount, $currency);
    }

    public function convertToBdt(float $amount, string $currency = 'BDT'): float
    {
        if (strtoupper($currency) === 'USDT') {
            return round($amount * $this->usdt_rate, 2);
        }

        return round($amount, 2);
    }

    public function formatMoney(float $bdtAmount, string $currency = 'BDT'): string
    {
        return \App\Support\CurrencyHelper::formatFromBdt($bdtAmount, $currency);
    }

    private static ?self $memoized = null;

    public static function current(): self
    {
        if (self::$memoized !== null) {
            return self::$memoized;
        }

        self::$memoized = Cache::remember('site_settings_current', 3600, function () {
            if (! Schema::hasTable('site_settings')) {
                return new self([
                    'app_name' => 'Task Platform',
                    'website_name' => 'Task Platform',
                    'website_tagline' => 'Web & App Workspace',
                    'website_title' => 'Task Platform',
                ]);
            }

            return self::first() ?? self::create([
                'app_name' => 'Task Platform',
                'website_name' => 'Task Platform',
                'website_tagline' => 'Web & App Workspace',
                'website_title' => 'Task Platform — Earn Rewards Completing Daily Tasks',
            ]);
        });

        return self::$memoized;
    }

    public static function clearCache(): void
    {
        self::$memoized = null;
        Cache::forget('site_settings_current');
    }

    public function getAppLogoUrlAttribute(): ?string
    {
        return $this->resolveAssetUrl($this->app_logo);
    }

    public function getWebsiteLogoUrlAttribute(): ?string
    {
        return $this->resolveAssetUrl($this->website_logo);
    }

    public function getWebsiteFaviconUrlAttribute(): ?string
    {
        return $this->resolveAssetUrl($this->website_favicon);
    }

    private function resolveAssetUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, 'uploads/')) {
            return asset($path);
        }

        return asset('storage/'.$path);
    }
}
