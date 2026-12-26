<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('album_id')->constrained('albums')->cascadeOnDelete();
            $table->char('file_hash', 64)->comment('文件哈希，用于去重');
            $table->string('path', 255);
            $table->string('thumb_small', 255)->nullable();
            $table->string('thumb_large', 255)->nullable();
            $table->string('webp_path', 255)->nullable();
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->unsignedInteger('size_kb')->nullable();
            $table->string('mime', 32)->nullable();
            $table->string('original_name', 191)->nullable();

            $table->timestamp('taken_at')->nullable();
            $table->string('camera', 64)->nullable();
            $table->decimal('lat', 10, 7)->nullable()->comment('WGS-84 原始纬度，仅后台可见');
            $table->decimal('lng', 10, 7)->nullable()->comment('WGS-84 原始经度，仅后台可见');
            $table->string('place', 128)->nullable();

            $table->string('caption', 255)->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->unique(['album_id', 'file_hash']);
            $table->index('taken_at');
            $table->index(['album_id', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photos');
    }
};
