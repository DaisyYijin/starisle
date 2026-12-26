<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Comment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'post_id',
        'page_id',
        'parent_id',
        'user_id',
        'author_name',
        'author_email',
        'author_url',
        'author_avatar',
        'content',
        'mood',
        'status',
        'is_admin',
        'depth',
        'ip',
        'user_agent',
    ];

    protected $hidden = [
        'author_email',
        'ip',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'is_admin' => 'boolean',
            'depth' => 'integer',
        ];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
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
