<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('footprint_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('footprint_id')->constrained('footprints')->cascadeOnDelete();
            $table->string('linkable_type', 32)->comment('post / album / photo');
            $table->unsignedBigInteger('linkable_id');
            $table->timestamps();

            $table->unique(['footprint_id', 'linkable_type', 'linkable_id'], 'uk_footprint_link');
            $table->index(['linkable_type', 'linkable_id'], 'idx_footprint_target');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('footprint_links');
    }
};
