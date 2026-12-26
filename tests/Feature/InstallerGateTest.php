<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * 未安装时站点必须把所有请求导向安装向导，这是首装安全基线。
 */
class InstallerGateTest extends TestCase
{
    public function test_home_redirects_to_installer_when_not_installed(): void
    {
        $lock = config('starisle.install.lock_file');

        if (is_file($lock)) {
            $this->markTestSkipped('当前环境已完成安装，跳过未安装场景断言。');
        }

        $this->get('/')->assertRedirect(route('install.requirements'));
    }

    public function test_installer_requirements_page_is_reachable(): void
    {
        $lock = config('starisle.install.lock_file');

        if (is_file($lock)) {
            $this->markTestSkipped('当前环境已完成安装，跳过未安装场景断言。');
        }

        $this->get('/install')->assertOk()->assertSee('环境检测');
    }
}
