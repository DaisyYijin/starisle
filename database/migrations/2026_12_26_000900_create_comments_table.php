<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->nullable()->constrained('posts')->cascadeOnDelete();
            $table->foreignId('page_id')->nullable()->constrained('pages')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('comments')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('author_name', 64);
            $table->string('author_email', 191)->nullable();
            $table->string('author_url', 255)->nullable();
            $table->string('author_avatar', 255)->nullable();
            $table->text('content');
            $table->string('mood', 16)->nullable();

            $table->enum('status', ['pending', 'approved', 'spam', 'rejected'])->default('pending');
            $table->boolean('is_admin')->default(false)->comment('博主回复标记');
            $table->unsignedSmallInteger('depth')->default(1);
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['post_id', 'status', 'created_at']);
            $table->index(['parent_id', 'created_at']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};
