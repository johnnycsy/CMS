<?php

namespace App\Http\Controllers\Cms\Controllers\User;

use App\Http\Controllers\Cms\Server\CrudServer;
use App\Http\Controllers\Cms\Server\UserServer;
use App\Http\Controllers\Concerns\HandlesCrudResources;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 用户模块接口入口。
 *
 * 提供核心用户信息与第三方系统登入账号的 CRUD 接口。
 */
class UserController extends Controller
{
    use HandlesCrudResources;

    public function __construct(private readonly UserServer $server) {}

    protected function server(): CrudServer
    {
        return $this->server;
    }

    /**
     * 获取核心用户信息与第三方系统登入账号的分页列表。
     *
     * 支持关键字搜索（name 字段）、各字段精确筛选、排序与分页（per_page）。
     */
    public function index(Request $request): LengthAwarePaginator
    {
        return $this->listCore($request->all());
    }

    /**
     * 新增一条用户模块数据。
     */
    public function store(Request $request): JsonResponse
    {
        return $this->storeCore($request->all());
    }

    /**
     * 按主键 ID 查询用户模块详情。
     */
    public function show(string $id): Model
    {
        return $this->showCore($id);
    }

    /**
     * 按主键 ID 更新用户模块数据。
     */
    public function update(string $id, Request $request): JsonResponse
    {
        return $this->updateCore($id, $request->all());
    }

    /**
     * 按主键 ID 删除用户模块数据。
     */
    public function destroy(string $id): JsonResponse
    {
        return $this->destroyCore($id);
    }
}
