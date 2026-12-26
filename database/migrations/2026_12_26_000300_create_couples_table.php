<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('couples', function (Blueprint $table) {
            $table->id();
            $table->char('invite_code', 8)->unique()->comment('8 位邀请码');
            $table->foreignId('user_a_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_b_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['pending', 'active', 'unbound'])->default('pending');
            $table->date('start_date')->nullable()->comment('在一起的第一天');
            $table->unsignedBigInteger('bgm_track_id')->nullable()->comment('情侣空间专属 BGM');
            $table->string('title', 64)->nullable()->comment('情侣空间标题');
            $table->timestamp('bound_at')->nullable();
            $table->timestamps();

            $table->unique('user_a_id');
            $table->index('user_b_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('couples');
    }
};
