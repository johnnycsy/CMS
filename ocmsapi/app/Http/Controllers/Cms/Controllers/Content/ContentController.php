<?php

namespace App\Http\Controllers\Cms\Controllers\Content;

use App\Http\Controllers\Cms\Server\ContentServer;
use App\Http\Controllers\Cms\Server\CrudServer;
use App\Http\Controllers\Concerns\HandlesCrudResources;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 内容分类模块接口入口。
 *
 * 提供导航分类、新闻分类、文章分类与图片无损压缩配置的 CRUD 接口。
 */
class ContentController extends Controller
{
    use HandlesCrudResources;

    public function __construct(private readonly ContentServer $server) {}

    protected function server(): CrudServer
    {
        return $this->server;
    }

    /**
     * 获取导航分类、新闻分类、文章分类与图片无损压缩配置的分页列表。
     *
     * 支持关键字搜索（name 字段）、各字段精确筛选、排序与分页（per_page）。
     */
    public function index(Request $request): LengthAwarePaginator
    {
        return $this->listCore($request->all());
    }

    /**
     * 新增一条内容分类模块数据。
     */
    public function store(Request $request): JsonResponse
    {
        return $this->storeCore($request->all());
    }

    /**
     * 按主键 ID 查询内容分类模块详情。
     */
    public function show(string $id): Model
    {
        return $this->showCore($id);
    }

    /**
     * 按主键 ID 更新内容分类模块数据。
     */
    public function update(string $id, Request $request): JsonResponse
    {
        return $this->updateCore($id, $request->all());
    }

    /**
     * 按主键 ID 删除内容分类模块数据。
     */
    public function destroy(string $id): JsonResponse
    {
        return $this->destroyCore($id);
    }
}
