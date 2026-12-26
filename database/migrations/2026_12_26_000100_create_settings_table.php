<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 128)->primary();
            $table->longText('value')->nullable();
            $table->string('group', 32)->default('general')->comment('site / review / mail / map / bgm');
            $table->string('type', 16)->default('string')->comment('string / bool / int / json / text');
            $table->string('remark', 255)->nullable();
            $table->timestamps();

            $table->index('group');
        });

        // 审核与互动默认值随迁移写入，保证后台设置页首次打开即有数据
        $now = now();
        $rows = [];

        foreach ((array) config('starisle.review', []) as $key => $value) {
            $rows[] = [
                'key' => $key,
                'value' => (string) $value,
                'group' => str_starts_with($key, 'comment') ? 'comment' : 'review',
                'type' => in_array($key, ['comment_max_depth', 'comment_rate_limit', 'wall_rate_limit'], true) ? 'int' : 'string',
                'remark' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $rows[] = ['key' => 'site_name', 'value' => 'Starisle', 'group' => 'site', 'type' => 'string', 'remark' => '站点名称', 'created_at' => $now, 'updated_at' => $now];
        $rows[] = ['key' => 'site_tagline', 'value' => '在星与海之间，记录生活', 'group' => 'site', 'type' => 'string', 'remark' => '站点副标题', 'created_at' => $now, 'updated_at' => $now];
        $rows[] = ['key' => 'site_start_date', 'value' => now()->toDateString(), 'group' => 'site', 'type' => 'string', 'remark' => '站点上线日期，用于运行天数', 'created_at' => $now, 'updated_at' => $now];
        $rows[] = ['key' => 'icp_number', 'value' => '', 'group' => 'site', 'type' => 'string', 'remark' => '备案号', 'created_at' => $now, 'updated_at' => $now];

        DB::table('settings')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
