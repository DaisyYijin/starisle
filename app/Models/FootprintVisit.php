<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FootprintVisit extends Model
{
    protected $fillable = [
        'footprint_id',
        'visited_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'visited_at' => 'date',
        ];
    }

    public function footprint(): BelongsTo
    {
        return $this->belongsTo(Footprint::class);
    }
}
