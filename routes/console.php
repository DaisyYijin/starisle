<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| 计划任务
|--------------------------------------------------------------------------
| 裸 PHP 部署需要在服务器 crontab 中执行：
|   * * * * * cd /path/to/starisle && php artisan schedule:run >> /dev/null 2>&1
| Docker 部署已由 scheduler 容器循环执行 schedule:run。
*/
Schedule::command('starisle:tick')->hourly()->withoutOverlapping();
