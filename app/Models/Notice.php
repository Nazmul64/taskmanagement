<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Notice extends Model
{
    protected $table = 'notices';

    protected $fillable = [
        'title',
        'body',
        'type',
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
        return Cache::remember('active_notices_list', 3600, function () {
            if (! Schema::hasTable('notices')) {
                return collect();
            }

            return self::where('is_active', true)
                ->orderBy('display_order')
                ->latest('id')
                ->get();
        });
    }

    public static function clearCache(): void
    {
        Cache::forget('active_notices_list');
    }
}
