<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('footprint_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('footprint_id')->constrained('footprints')->cascadeOnDelete();
            $table->date('visited_at');
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['footprint_id', 'visited_at']);
            $table->index('visited_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('footprint_visits');
    }
};
