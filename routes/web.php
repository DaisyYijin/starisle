<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Install\InstallController;
use App\Http\Controllers\Site\EntryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 前台
|--------------------------------------------------------------------------
| 根地址按安装状态分派：未安装时直接显示部署页面，安装完成后显示博客主页。
*/
Route::get('/', EntryController::class)->name('home');

/*
|--------------------------------------------------------------------------
| 首装向导（安装完成后由 EnsureInstalled 自动封闭）
|--------------------------------------------------------------------------
*/
Route::prefix('install')->name('install.')->group(function () {
    Route::get('/', [InstallController::class, 'requirements'])->name('requirements');
    Route::get('/database', [InstallController::class, 'database'])->name('database');
    Route::post('/database', [InstallController::class, 'storeDatabase'])->name('database.store');
    Route::get('/admin', [InstallController::class, 'admin'])->name('admin');
    Route::post('/admin', [InstallController::class, 'storeAdmin'])->name('admin.store');
    Route::get('/site', [InstallController::class, 'site'])->name('site');
    Route::post('/site', [InstallController::class, 'storeSite'])->name('site.store');
    Route::get('/finish', [InstallController::class, 'finish'])->name('finish');
});

/*
|--------------------------------------------------------------------------
| 后台
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.attempt');
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('admin')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('settings/site', [SettingController::class, 'edit'])->name('settings.site');
        Route::post('settings/site', [SettingController::class, 'update'])->name('settings.site.update');

        Route::get('settings/modules', [ModuleController::class, 'index'])->name('settings.modules');
        Route::post('settings/modules', [ModuleController::class, 'update'])->name('settings.modules.update');

        Route::get('settings/review', [ReviewController::class, 'edit'])->name('settings.review');
        Route::post('settings/review', [ReviewController::class, 'update'])->name('settings.review.update');
    });
});
