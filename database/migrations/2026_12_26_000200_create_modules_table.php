<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique()->comment('模块标识');
            $table->string('name', 64)->comment('模块名称');
            $table->string('group', 32)->default('content')->comment('content / interaction / couple / footprint / experience');
            $table->string('description', 255)->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->boolean('is_locked')->default(false)->comment('核心模块不允许关闭');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->index(['group', 'sort']);
        });

        $now = now();
        $rows = [];
        $sort = 0;

        foreach ((array) config('starisle.modules', []) as $key => $module) {
            $rows[] = [
                'key' => $key,
                'name' => $module['name'] ?? $key,
                'group' => $module['group'] ?? 'content',
                'description' => $module['description'] ?? null,
                'is_enabled' => (bool) ($module['default'] ?? false),
                'is_locked' => (bool) ($module['locked'] ?? false),
                'sort' => $sort += 10,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('modules')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('modules');
    }
};
