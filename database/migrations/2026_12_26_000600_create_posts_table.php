<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('couple_id')->nullable()->constrained('couples')->nullOnDelete();

            $table->string('slug', 128)->unique();
            $table->string('title', 191);
            $table->string('excerpt', 500)->nullable();
            $table->longText('content_md')->nullable()->comment('Markdown 源文');
            $table->longText('content_html')->nullable()->comment('渲染后的 HTML 缓存');

            $table->string('cover_path', 255)->nullable();
            $table->enum('status', ['draft', 'published', 'scheduled'])->default('draft');
            $table->enum('visibility', ['public', 'private', 'couple'])->default('public');
            $table->boolean('is_pinned')->default(false);
            $table->boolean('allow_comments')->default(true);

            $table->unsignedBigInteger('views')->default(0);
            $table->unsignedInteger('word_count')->default(0);
            $table->unsignedSmallInteger('reading_time')->default(0)->comment('预计阅读分钟数');

            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
            $table->index(['is_pinned', 'published_at']);
            $table->index('views');
            $table->fullText(['title', 'excerpt']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
