<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('albums', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('title', 128);
            $table->string('description', 255)->nullable();
            $table->string('cover_path', 255)->nullable();
            $table->enum('visibility', ['public', 'private', 'couple'])->default('public');
            $table->foreignId('couple_id')->nullable()->constrained('couples')->nullOnDelete();
            $table->unsignedInteger('photo_count')->default(0);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->index('visibility');
            $table->index(['couple_id', 'visibility']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('albums');
    }
};
