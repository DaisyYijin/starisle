<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Album extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'description',
        'cover_path',
        'visibility',
        'couple_id',
        'photo_count',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'photo_count' => 'integer',
            'sort' => 'integer',
        ];
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class);
    }

    public function couple(): BelongsTo
    {
        return $this->belongsTo(Couple::class);
    }

    public function scopePubliclyVisible($query)
    {
        return $query->where('visibility', 'public');
    }
}
