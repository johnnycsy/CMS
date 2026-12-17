<?php

namespace App\Http\Controllers\Cms\Controllers\System;

use App\Http\Controllers\Cms\Server\CrudServer;
use App\Http\Controllers\Cms\Server\SystemServer;
use App\Http\Controllers\Concerns\HandlesCrudResources;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 系统配置模块接口入口。
 *
 * 提供系统初始化安装配置与站长联络方式配置的 CRUD 接口。
 */
class SystemController extends Controller
{
    use HandlesCrudResources;

    public function __construct(private readonly SystemServer $server) {}

    protected function server(): CrudServer
    {
        return $this->server;
    }

    /**
     * 获取系统初始化安装配置与站长联络方式配置的分页列表。
     *
     * 支持关键字搜索（name 字段）、各字段精确筛选、排序与分页（per_page）。
     */
    public function index(Request $request): LengthAwarePaginator
    {
        return $this->listCore($request->all());
    }

    /**
     * 新增一条系统配置模块数据。
     */
    public function store(Request $request): JsonResponse
    {
        return $this->storeCore($request->all());
    }

    /**
     * 按主键 ID 查询系统配置模块详情。
     */
    public function show(string $id): Model
    {
        return $this->showCore($id);
    }

    /**
     * 按主键 ID 更新系统配置模块数据。
     */
    public function update(string $id, Request $request): JsonResponse
    {
        return $this->updateCore($id, $request->all());
    }

    /**
     * 按主键 ID 删除系统配置模块数据。
     */
    public function destroy(string $id): JsonResponse
    {
        return $this->destroyCore($id);
    }
}
