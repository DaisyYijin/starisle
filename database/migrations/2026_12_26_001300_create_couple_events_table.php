<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('couple_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('couple_id')->constrained('couples')->cascadeOnDelete();
            $table->string('title', 64);
            $table->date('event_date');
            $table->enum('repeat_type', ['none', 'yearly'])->default('yearly');
            $table->string('icon', 32)->nullable();
            $table->unsignedSmallInteger('remind_days')->default(0);
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['couple_id', 'event_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('couple_events');
    }
};
