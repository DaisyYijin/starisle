<?php

namespace App\Providers;

use App\Services\InstallService;
use App\Services\ModuleService;
use App\Services\SettingService;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingService::class);
        $this->app->singleton(ModuleService::class);
        $this->app->singleton(InstallService::class);
    }

    public function boot(): void
    {
        $this->ensureInstallKey();
        $this->configureUrl();
        $this->shareLayoutData();
    }

    /**
     * 尚未安装（.env 里还没有 APP_KEY）时给一份临时密钥，
     * 否则安装向导自己的 session cookie 都无法加密，页面会直接 500。
     * 安装完成后真实密钥会写入 .env，临时密钥随即失效。
     */
    protected function ensureInstallKey(): void
    {
        if (! blank(config('app.key'))) {
            return;
        }

        config([
            'app.key' => 'base64:'.base64_encode(hash('sha256', 'starisle-installer', true)),
        ]);
    }

    /**
     * 站点以 https 部署时强制生成 https 链接，避免混合内容。
     */
    protected function configureUrl(): void
    {
        $url = (string) config('app.url');

        if (str_starts_with($url, 'https://')) {
            URL::forceScheme('https');
        }
    }

    /**
     * 视图公共变量：站点名、副标题、模块开关。
     */
    protected function shareLayoutData(): void
    {
        View::composer(['layouts.*', 'site.*', 'admin.*'], function ($view) {
            $settings = $this->app->make(SettingService::class);
            $modules = $this->app->make(ModuleService::class);

            $view->with([
                'siteName' => $settings->get('site_name', config('app.name', 'Starisle')),
                'siteTagline' => $settings->get('site_tagline', ''),
                'siteIcp' => $settings->get('icp_number', ''),
                'moduleEnabled' => static fn (string $key): bool => $modules->isEnabled($key),
                'starisleVersion' => (string) config('starisle.version', '1.0.0'),
            ]);
        });
    }
}
