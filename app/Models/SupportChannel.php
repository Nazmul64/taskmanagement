<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SupportChannel extends Model
{
    protected $table = 'support_channels';

    protected $fillable = [
        'platform',
        'label',
        'handle_or_number',
        'url',
        'is_active',
        'display_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'display_order' => 'integer',
        ];
    }

    public static function activeCached(): Collection
    {
        return Cache::remember('active_support_channels', 3600, function () {
            if (! Schema::hasTable('support_channels')) {
                return collect();
            }

            return self::where('is_active', true)
                ->orderBy('display_order')
                ->orderBy('id')
                ->get();
        });
    }

    public static function clearCache(): void
    {
        Cache::forget('active_support_channels');
    }
}
