<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Footprint extends Model
{
    public const STATUS_VISITED = 'visited';

    public const STATUS_LIVED = 'lived';

    public const STATUS_WISHLIST = 'wishlist';

    protected $fillable = [
        'city_id',
        'status',
        'first_visit_at',
        'last_visit_at',
        'visit_count',
        'note',
        'cover_photo_id',
        'is_public',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'first_visit_at' => 'date',
            'last_visit_at' => 'date',
            'visit_count' => 'integer',
            'is_public' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(GeoCity::class, 'city_id');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(FootprintVisit::class);
    }

    public function links(): HasMany
    {
        return $this->hasMany(FootprintLink::class);
    }

    public function coverPhoto(): BelongsTo
    {
        return $this->belongsTo(Photo::class, 'cover_photo_id');
    }

    public function scopePubliclyVisible($query)
    {
        return $query->where('is_public', true);
    }
}
