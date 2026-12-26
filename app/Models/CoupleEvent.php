<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoupleEvent extends Model
{
    protected $fillable = [
        'couple_id',
        'title',
        'event_date',
        'repeat_type',
        'icon',
        'remind_days',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'remind_days' => 'integer',
        ];
    }

    public function couple(): BelongsTo
    {
        return $this->belongsTo(Couple::class);
    }
}
