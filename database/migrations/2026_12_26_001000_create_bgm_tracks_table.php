<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bgm_tracks', function (Blueprint $table) {
            $table->id();
            $table->string('netease_id', 32)->comment('网易云歌曲 ID 或歌单 ID');
            $table->unsignedTinyInteger('source_type')->default(1)->comment('1=单曲 0=歌单');
            $table->string('name', 128);
            $table->string('artist', 128)->nullable();
            $table->string('cover_path', 255)->nullable();
            $table->string('cover_url', 500)->nullable();
            $table->unsignedInteger('duration')->nullable()->comment('秒');
            $table->boolean('available')->default(true)->comment('版权可用性，前台据此置灰');
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('synced_at')->nullable()->comment('元数据最近同步时间');
            $table->timestamps();

            $table->unique(['source_type', 'netease_id']);
            $table->index(['is_active', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bgm_tracks');
    }
};
