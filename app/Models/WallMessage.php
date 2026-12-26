<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class WallMessage extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'nickname',
        'email',
        'avatar_path',
        'content',
        'mood',
        'color',
        'status',
        'is_pinned',
        'reply',
        'ip',
        'user_agent',
    ];

    protected $hidden = [
        'email',
        'ip',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }
}
