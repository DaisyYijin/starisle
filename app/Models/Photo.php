<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Photo extends Model
{
    protected $fillable = [
        'album_id',
        'file_hash',
        'path',
        'thumb_small',
        'thumb_large',
        'webp_path',
        'width',
        'height',
        'size_kb',
        'mime',
        'original_name',
        'taken_at',
        'camera',
        'lat',
        'lng',
        'place',
        'caption',
        'sort',
    ];

    protected $hidden = [
        'lat',
        'lng',
    ];

    protected function casts(): array
    {
        return [
            'taken_at' => 'datetime',
            'lat' => 'float',
            'lng' => 'float',
            'width' => 'integer',
            'height' => 'integer',
            'size_kb' => 'integer',
            'sort' => 'integer',
        ];
    }

    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }
}
