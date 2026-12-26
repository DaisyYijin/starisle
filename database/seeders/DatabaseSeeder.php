<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * 第一批代码不写入演示数据，避免污染正式站点。
     * 站点设置与功能开关由迁移文件自动写入，管理员由安装向导创建。
     */
    public function run(): void
    {
        //
    }
}
