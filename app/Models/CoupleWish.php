<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoupleWish extends Model
{
    protected $fillable = [
        'couple_id',
        'title',
        'note',
        'done',
        'done_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'done' => 'boolean',
            'done_at' => 'datetime',
        ];
    }

    public function couple(): BelongsTo
    {
        return $this->belongsTo(Couple::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
