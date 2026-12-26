<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Couple extends Model
{
    protected $fillable = [
        'invite_code',
        'user_a_id',
        'user_b_id',
        'status',
        'start_date',
        'bgm_track_id',
        'title',
        'bound_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'bound_at' => 'datetime',
            'bgm_track_id' => 'integer',
        ];
    }

    public function userA(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_a_id');
    }

    public function userB(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_b_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(CoupleEvent::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(LoveNote::class);
    }

    public function wishes(): HasMany
    {
        return $this->hasMany(CoupleWish::class);
    }

    public function albums(): HasMany
    {
        return $this->hasMany(Album::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->user_b_id !== null;
    }

    public function containsUser(int $userId): bool
    {
        return $this->user_a_id === $userId || $this->user_b_id === $userId;
    }
}
