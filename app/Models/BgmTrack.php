<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BgmTrack extends Model
{
    public const SOURCE_PLAYLIST = 0;

    public const SOURCE_SONG = 1;

    protected $fillable = [
        'netease_id',
        'source_type',
        'name',
        'artist',
        'cover_path',
        'cover_url',
        'duration',
        'available',
        'sort',
        'is_active',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'source_type' => 'integer',
            'duration' => 'integer',
            'available' => 'boolean',
            'is_active' => 'boolean',
            'sort' => 'integer',
            'synced_at' => 'datetime',
        ];
    }

    public function scopePlayable($query)
    {
        return $query->where('is_active', true)->where('available', true);
    }
}
