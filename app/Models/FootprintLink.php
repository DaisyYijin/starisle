<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FootprintLink extends Model
{
    protected $fillable = [
        'footprint_id',
        'linkable_type',
        'linkable_id',
    ];

    public function footprint(): BelongsTo
    {
        return $this->belongsTo(Footprint::class);
    }

    /**
     * 关联目标类型映射：linkable_type 存短标识，便于后续批量统计。
     */
    public static function typeMap(): array
    {
        return [
            'post' => Post::class,
            'album' => Album::class,
            'photo' => Photo::class,
        ];
    }
}
