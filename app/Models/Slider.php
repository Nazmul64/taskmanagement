<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Slider extends Model
{
    protected $table = 'sliders';

    protected $fillable = [
        'image',
        'link_url',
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

    public function getImageUrlAttribute(): string
    {
        if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
            return $this->image;
        }
        if (str_starts_with($this->image, 'uploads/')) {
            return asset($this->image);
        }

        return asset('storage/'.$this->image);
    }

    public static function activeCached(): Collection
    {
        return Cache::remember('active_sliders_list', 3600, function () {
            if (! Schema::hasTable('sliders')) {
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
        Cache::forget('active_sliders_list');
    }
}
