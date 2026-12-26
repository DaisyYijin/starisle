<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('slug', 128)->unique();
            $table->string('title', 191);
            $table->longText('content_md')->nullable();
            $table->longText('content_html')->nullable();
            $table->enum('status', ['draft', 'published'])->default('published');
            $table->string('template', 64)->default('page')->comment('页面模板');
            $table->boolean('show_in_nav')->default(false);
            $table->unsignedInteger('sort')->default(0);
            $table->string('seo_title', 191)->nullable();
            $table->string('seo_description', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
