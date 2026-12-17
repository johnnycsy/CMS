<?php

namespace App\Providers;

use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\RouteInfo;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** 控制器类名 => API 文档中文标签 */
    private const DOC_TAGS = [
        'DatabaseInitializerController' => '系统初始化',
        'ContentController' => '内容分类模块',
        'ProductController' => '商品模块',
        'UserController' => '用户模块',
        'TradeController' => '交易模块',
        'SystemController' => '系统配置模块',
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Scramble::$tagResolver = static function (RouteInfo $routeInfo, Operation $operation): array {
            $className = $routeInfo->className();
            $shortName = $className ? class_basename($className) : '';

            return [self::DOC_TAGS[$shortName] ?? '其他'];
        };
    }
}
