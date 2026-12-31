<?php

use App\Http\Controllers\ocms\Router\AppRouter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// ocms 模块路由（/api/app/...）
new AppRouter;
