<?php

/**
 * File Name: AppRouter.php
 * Project Name: ocmsapi
 * Author: johnny
 * Created Date: 2026/12/31
 * Description: ocms 路由注册
 */

namespace App\Http\Controllers\ocms\Router;

use App\Http\Controllers\ocms\Controllers\ContentControllers;
use App\Http\Controllers\ocms\Controllers\NavigationControllers;
use App\Http\Controllers\ocms\Controllers\NewControllers;
use App\Http\Controllers\ocms\Controllers\UserControllers;
use Illuminate\Support\Facades\Route;

/**
 * ocms 接口路由
 *
 * 分类统一走 class 前缀，业务数据统一走 item 前缀，用户统一走 user 前缀
 */
class AppRouter
{
    public function __construct()
    {
        Route::prefix('app')->group(function () {
            $this->NewInfo();
            $this->NavigationInit();
            $this->ContentInit();
            $this->UserInit();
        });
    }

    /**
     * 新闻路由
     */
    public function NewInfo(): void
    {
        Route::prefix('new')->controller(NewControllers::class)->group(function () {
            Route::prefix('class')->group(function () {
                Route::post('new', 'NewClass')->name('ocms.new.class.new');
                Route::post('set', 'SetClass')->name('ocms.new.class.set');
                Route::get('get', 'GetClass')->name('ocms.new.class.get');
                Route::get('target', 'GetClassTarget')->name('ocms.new.class.target');
                Route::post('del', 'DelClass')->name('ocms.new.class.del');
            });

            Route::prefix('item')->group(function () {
                Route::post('new', 'NewInfo')->name('ocms.new.item.new');
                Route::post('set', 'SetInfo')->name('ocms.new.item.set');
                Route::get('get', 'GetInfo')->name('ocms.new.item.get');
                Route::get('target', 'GetInfoTarget')->name('ocms.new.item.target');
                Route::post('del', 'DelInfo')->name('ocms.new.item.del');
            });
        });
    }

    /**
     * 导航路由
     */
    public function NavigationInit(): void
    {
        Route::prefix('nav')->controller(NavigationControllers::class)->group(function () {
            Route::prefix('class')->group(function () {
                Route::post('new', 'NewClass')->name('ocms.nav.class.new');
                Route::post('set', 'SetClass')->name('ocms.nav.class.set');
                Route::get('get', 'GetClass')->name('ocms.nav.class.get');
                Route::get('target', 'GetClassTarget')->name('ocms.nav.class.target');
                Route::post('del', 'DelClass')->name('ocms.nav.class.del');
            });

            Route::prefix('item')->group(function () {
                Route::post('new', 'NewNav')->name('ocms.nav.item.new');
                Route::post('set', 'SetNav')->name('ocms.nav.item.set');
                Route::get('get', 'GetNav')->name('ocms.nav.item.get');
                Route::get('target', 'GetNavTarget')->name('ocms.nav.item.target');
                Route::post('del', 'DelNav')->name('ocms.nav.item.del');
            });
        });
    }

    /**
     * 内容路由
     */
    public function ContentInit(): void
    {
        Route::prefix('content')->controller(ContentControllers::class)->group(function () {
            Route::prefix('class')->group(function () {
                Route::post('new', 'NewClass')->name('ocms.content.class.new');
                Route::post('set', 'SetClass')->name('ocms.content.class.set');
                Route::get('get', 'GetClass')->name('ocms.content.class.get');
                Route::get('target', 'GetClassTarget')->name('ocms.content.class.target');
                Route::post('del', 'DelClass')->name('ocms.content.class.del');
            });

            Route::prefix('item')->group(function () {
                Route::post('new', 'NewContent')->name('ocms.content.item.new');
                Route::post('set', 'SetContent')->name('ocms.content.item.set');
                Route::get('get', 'GetContent')->name('ocms.content.item.get');
                Route::get('target', 'GetContentTarget')->name('ocms.content.item.target');
                Route::post('del', 'DelContent')->name('ocms.content.item.del');
            });
        });
    }

    /**
     * 用户路由
     */
    public function UserInit(): void
    {
        Route::prefix('user')->controller(UserControllers::class)->group(function () {
            Route::post('new', 'NewUser')->name('ocms.user.new');
            Route::post('set', 'SetUser')->name('ocms.user.set');
            Route::get('get', 'GetUser')->name('ocms.user.get');
            Route::get('target', 'GetUserTarget')->name('ocms.user.target');
            Route::post('del', 'DelUser')->name('ocms.user.del');
        });
    }
}
