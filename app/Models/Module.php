<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Module extends Model
{
    protected $fillable = [
        'key',
        'name',
        'group',
        'description',
        'is_enabled',
        'is_locked',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'is_locked' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function scopeEnabled($query)
    {
        return $query->where('is_enabled', true);
    }
}
