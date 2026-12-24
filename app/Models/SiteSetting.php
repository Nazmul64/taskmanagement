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
        'social_posts_enabled',
        'social_image_posts_enabled',
        'privacy_policy',
        'terms_of_service',
        'telegram_bot_token',
        'telegram_chat_id',
        'telegram_notify_enabled',
    ];

    protected function casts(): array
    {
        return [
            'usdt_to_bdt_rate' => 'decimal:4',
            'social_posts_enabled' => 'boolean',
            'social_image_posts_enabled' => 'boolean',
            'telegram_notify_enabled' => 'boolean',
        ];
    }

    public function getUsdtRateAttribute(): float
    {
        $rate = (float) ($this->usdt_to_bdt_rate ?? 120);

        return $rate > 0 ? $rate : 120.0;
    }

    public function getEffectivePrivacyPolicyAttribute(): string
    {
        if (! empty(trim((string) $this->privacy_policy))) {
            return (string) $this->privacy_policy;
        }

        $app = $this->app_name ?: ($this->website_name ?: 'Social Community Workspace');

        return <<<TEXT
Privacy Policy — {$app}

Last Updated: December 2026

Welcome to {$app}, a Social Community & Workspace platform. Your privacy and safety are important to us.

1. Information We Collect
- Account details you provide during registration (name, email, phone number, country, and optional profile photo).
- Community content you voluntarily share (posts, photos, comments, friend requests, and messages).
- Support inquiries and verification documents if you request verified profile status.

2. How We Use Your Information
- To operate and personalize your Social Community & Workspace experience.
- To enable social features such as posts, likes, comments, friend connections, and live messaging.
- To maintain community safety, moderate reported content, and prevent abuse or spam.

3. User Safety, Blocking & Content Moderation
- You can block any user at any time to hide their posts and prevent them from messaging or contacting you.
- You can report any inappropriate post directly from the post menu; our moderation team reviews all reports promptly.

4. Account Deletion & Data Removal
- You can permanently delete your account at any time from Profile Settings inside the app or website, or via our Account Deletion page. Once deleted, your profile and login access are permanently removed.

5. Contact Us
- If you have questions about this Privacy Policy or your personal data, please contact us through the in-app Support Live Chat.
TEXT;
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
