<?php

namespace App\Modules\Task\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TaskCategory extends Model
{
    use SoftDeletes;

    protected $table = 'task_categories';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'subcategories',
        'icon',
        'is_active',
        'display_order',
    ];

    protected function casts(): array
    {
        return [
            'subcategories' => 'array',
            'is_active' => 'boolean',
            'display_order' => 'integer',
        ];
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }
}
