<?php

namespace App\Console\Commands;

use App\Models\Album;
use App\Models\Footprint;
use App\Models\Photo;
use App\Models\Post;
use Illuminate\Console\Command;
use Throwable;

/**
 * 每小时巡检：定时发布文章、校正相册与足迹的计数缓存。
 */
class TickCommand extends Command
{
    protected $signature = 'starisle:tick';

    protected $description = 'Starisle 定时巡检：发布到期文章、校正相册与足迹统计';

    public function handle(): int
    {
        try {
            $published = Post::query()
                ->where('status', 'scheduled')
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->update(['status' => 'published']);

            Album::query()->each(function (Album $album) {
                $count = Photo::query()->where('album_id', $album->id)->count();

                if ($album->photo_count !== $count) {
                    $album->forceFill(['photo_count' => $count])->save();
                }
            });

            Footprint::query()->each(function (Footprint $footprint) {
                $count = $footprint->visits()->count();
                $last = $footprint->visits()->max('visited_at');

                $footprint->forceFill([
                    'visit_count' => max(1, $count),
                    'last_visit_at' => $last ?: $footprint->last_visit_at,
                ])->save();
            });

            $this->info(sprintf('巡检完成：发布文章 %d 篇。', $published));

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('巡检失败：'.$e->getMessage());

            return self::FAILURE;
        }
    }
}
