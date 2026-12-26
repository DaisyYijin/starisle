<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('footprints', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('city_id');
            $table->enum('status', ['visited', 'lived', 'wishlist'])->default('visited');
            $table->date('first_visit_at')->nullable();
            $table->date('last_visit_at')->nullable();
            $table->unsignedSmallInteger('visit_count')->default(1);
            $table->string('note', 255)->nullable()->comment('一句话回忆');
            $table->foreignId('cover_photo_id')->nullable()->constrained('photos')->nullOnDelete();
            $table->boolean('is_public')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->unique('city_id');
            $table->index(['status', 'is_public']);
            $table->foreign('city_id')->references('id')->on('geo_cities')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('footprints');
    }
};
