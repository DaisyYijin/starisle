<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FriendLink extends Model
{
    protected $fillable = [
        'name',
        'url',
        'logo_path',
        'description',
        'email',
        'status',
        'is_visible',
        'sort',
        'remark',
        'ip',
    ];

    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved')->where('is_visible', true);
    }
}
