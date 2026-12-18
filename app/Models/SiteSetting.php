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
    ];

    public static function current(): self
    {
        return Cache::remember('site_settings_current', 3600, function () {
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
    }

    public static function clearCache(): void
    {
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
