<?php

use App\Http\Controllers\Cms\Controllers\Content\ContentController;
use App\Http\Controllers\Cms\Controllers\Product\ProductController;
use App\Http\Controllers\Cms\Controllers\System\SystemController;
use App\Http\Controllers\Cms\Controllers\SystemConfiguration\DatabaseInitializerController;
use App\Http\Controllers\Cms\Controllers\Trade\TradeController;
use App\Http\Controllers\Cms\Controllers\User\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('system/install')->controller(DatabaseInitializerController::class)->group(function () {
    Route::get('status', 'status');
    Route::post('test-connection', 'testConnection');
    Route::post('initialize', 'initialize');
});

$registerCmsCrud = static function (string $prefix, string $controller, array $resources): void {
    foreach ($resources as $resource) {
        $uri = $prefix.'/'.$resource;
        $itemUri = $uri.'/{id}';

        $routes = [
            Route::get($uri, [$controller, 'index']),
            Route::post($uri, [$controller, 'store']),
            Route::get($itemUri, [$controller, 'show'])->whereNumber('id'),
            Route::put($itemUri, [$controller, 'update'])->whereNumber('id'),
            Route::patch($itemUri, [$controller, 'update'])->whereNumber('id'),
            Route::delete($itemUri, [$controller, 'destroy'])->whereNumber('id'),
        ];

        foreach ($routes as $route) {
            $route->action['resource'] = $resource;
        }
    }
};

$registerCmsCrud('content', ContentController::class, [
    'navigation-categories',
    'news-categories',
    'article-categories',
    'image-compress-configs',
]);

$registerCmsCrud('product', ProductController::class, [
    'product-categories',
    'products',
    'product-specs',
    'product-spec-values',
    'product-skus',
]);

$registerCmsCrud('user', UserController::class, [
    'cms-users',
    'user-oauths',
]);

$registerCmsCrud('trade', TradeController::class, [
    'shipping-rules',
    'carts',
    'orders',
    'order-items',
]);

$registerCmsCrud('system', SystemController::class, [
    'system-configs',
    'webmaster-contacts',
]);
