<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('friend_links', function (Blueprint $table) {
            $table->id();
            $table->string('name', 64);
            $table->string('url', 255);
            $table->string('logo_path', 255)->nullable();
            $table->string('description', 255)->nullable();
            $table->string('email', 191)->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->string('remark', 255)->nullable()->comment('后台备注');
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['status', 'is_visible', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('friend_links');
    }
};
