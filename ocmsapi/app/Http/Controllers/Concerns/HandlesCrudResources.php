<?php

namespace App\Http\Controllers\Concerns;

use App\Http\Controllers\Cms\Server\CrudServer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * 为模块 Controller 提供统一的 CRUD 业务处理。
 *
 * 资源标识由路由 action 的 resource 属性提供，使用方需注入 CrudServer 子类实例。
 * 各 Controller 覆写公开的 index/store/show/update/destroy 方法并添加中文 PHPDoc，
 * 本 trait 仅提供受保护的核心实现，避免文档标签被 trait 统一读取。
 */
trait HandlesCrudResources
{
    abstract protected function server(): CrudServer;

    /** @param  array<string, mixed>  $filters */
    protected function listCore(array $filters): LengthAwarePaginator
    {
        return $this->server()->list($this->currentResource(), $filters);
    }

    /** @param  array<string, mixed>  $data */
    protected function storeCore(array $data): JsonResponse
    {
        $resource = $this->currentResource();
        $model = $this->server()->create($resource, $this->validateData($resource, $data));

        return response()->json([
            'message' => $this->label($resource).'创建成功',
            'data' => $model,
        ], Response::HTTP_CREATED);
    }

    protected function showCore(string $id): Model
    {
        return $this->server()->find($this->currentResource(), (int) $id);
    }

    /** @param  array<string, mixed>  $data */
    protected function updateCore(string $id, array $data): JsonResponse
    {
        $resource = $this->currentResource();
        $model = $this->server()->update($resource, (int) $id, $this->validateData($resource, $data, (int) $id));

        return response()->json([
            'message' => $this->label($resource).'更新成功',
            'data' => $model,
        ]);
    }

    protected function destroyCore(string $id): JsonResponse
    {
        $resource = $this->currentResource();
        $this->server()->delete($resource, (int) $id);

        return response()->json(['message' => $this->label($resource).'删除成功']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function validateData(string $resource, array $data, ?int $id = null): array
    {
        $rules = $this->server()->rules($resource, $id);

        return validator($data, $rules)->validate();
    }

    private function currentResource(): string
    {
        $resource = request()->route()?->getAction('resource');

        if (! is_string($resource) || ! $this->server()->supports($resource)) {
            throw new InvalidArgumentException('未知资源：'.(is_string($resource) ? $resource : 'null'));
        }

        return $resource;
    }

    private function label(string $resource): string
    {
        return $this->server()->labels()[$resource] ?? $resource;
    }
}
