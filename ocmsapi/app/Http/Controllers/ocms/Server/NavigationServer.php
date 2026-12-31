<?php

/**
 * File Name: NavigationServer.php
 * Project Name: ocmsapi
 * Author: johnny
 * Created Date: 2026/12/31
 * Description: 导航业务逻辑
 */

namespace App\Http\Controllers\ocms\Server;

use App\Http\Controllers\ocms\Entity\NavigationClassEntity;
use App\Http\Controllers\ocms\Entity\NavigationEntity;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/**
 * 导航模块业务逻辑
 *
 * 统一使用 new / set / get / del 作为方法入口，新增与更新均包含基础重复数据校验；
 * 列表查询统一分页（page 默认 1，size 默认 10），单条查询走 *Target 方法
 */
class NavigationServer extends BaseServer
{
    /**
     * 新增导航分类
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException 同级分类下分类名称重复
     */
    public function newClass(array $attributes): NavigationClassEntity
    {
        $this->ensureClassNameIsAvailable(
            (string) $attributes['nav_class_name'],
            (int) ($attributes['nav_superior_id'] ?? 0),
        );

        return NavigationClassEntity::create($attributes);
    }

    /**
     * 修改导航分类
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException 同级分类下分类名称重复
     */
    public function setClass(int $id, array $attributes): NavigationClassEntity
    {
        $class = NavigationClassEntity::findOrFail($id);

        $this->ensureClassNameIsAvailable(
            (string) ($attributes['nav_class_name'] ?? $class->nav_class_name),
            (int) ($attributes['nav_superior_id'] ?? $class->nav_superior_id),
            $class->id,
        );

        $class->fill($attributes)->save();

        return $class;
    }

    /**
     * 查询导航分类（分页列表）
     *
     * @param  array{nav_affiliated_id?: int|string, nav_superior_id?: int|string, keyword?: string, page?: int|string, size?: int|string}  $filters
     * @return LengthAwarePaginator<int, NavigationClassEntity>
     */
    public function getClass(array $filters = []): LengthAwarePaginator
    {
        return NavigationClassEntity::query()
            ->when(isset($filters['nav_affiliated_id']), fn ($query) => $query->where('nav_affiliated_id', $filters['nav_affiliated_id']))
            ->when(isset($filters['nav_superior_id']), fn ($query) => $query->where('nav_superior_id', $filters['nav_superior_id']))
            ->when(! empty($filters['keyword']), fn ($query) => $query->where('nav_class_name', 'like', '%'.$filters['keyword'].'%'))
            ->orderBy('nav_order_nums')
            ->orderBy('id')
            ->paginate(
                perPage: $this->resolvePageSize($filters),
                page: $this->resolvePage($filters),
            );
    }

    /**
     * 查询单个导航分类
     */
    public function getClassTarget(int $id): NavigationClassEntity
    {
        return NavigationClassEntity::findOrFail($id);
    }

    /**
     * 删除导航分类
     */
    public function delClass(int $id): bool
    {
        return NavigationClassEntity::query()->whereKey($id)->delete() > 0;
    }

    /**
     * 新增导航
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException 导航名称或导航编码重复
     */
    public function newNav(array $attributes): NavigationEntity
    {
        $this->ensureNavIsAvailable(
            (string) $attributes['nav_name'],
            $attributes['nav_code'] ?? null,
        );

        return NavigationEntity::create($attributes);
    }

    /**
     * 修改导航
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException 导航名称或导航编码重复
     */
    public function setNav(int $id, array $attributes): NavigationEntity
    {
        $nav = NavigationEntity::findOrFail($id);

        $this->ensureNavIsAvailable(
            (string) ($attributes['nav_name'] ?? $nav->nav_name),
            $attributes['nav_code'] ?? $nav->nav_code,
            $nav->id,
        );

        $nav->fill($attributes)->save();

        return $nav;
    }

    /**
     * 查询导航（分页列表）
     *
     * @param  array{nav_code?: string, nav_visible?: int|string, keyword?: string, page?: int|string, size?: int|string}  $filters
     * @return LengthAwarePaginator<int, NavigationEntity>
     */
    public function getNav(array $filters = []): LengthAwarePaginator
    {
        return NavigationEntity::query()
            ->when(isset($filters['nav_code']), fn ($query) => $query->where('nav_code', $filters['nav_code']))
            ->when(isset($filters['nav_visible']), fn ($query) => $query->where('nav_visible', $filters['nav_visible']))
            ->when(! empty($filters['keyword']), fn ($query) => $query->where('nav_name', 'like', '%'.$filters['keyword'].'%'))
            ->orderBy('nav_order')
            ->orderBy('id')
            ->paginate(
                perPage: $this->resolvePageSize($filters),
                page: $this->resolvePage($filters),
            );
    }

    /**
     * 查询单个导航
     */
    public function getNavTarget(int $id): NavigationEntity
    {
        return NavigationEntity::findOrFail($id);
    }

    /**
     * 删除导航
     */
    public function delNav(int $id): bool
    {
        return NavigationEntity::query()->whereKey($id)->delete() > 0;
    }

    /**
     * 校验同级分类下的导航分类名称是否重复
     *
     * @throws ValidationException
     */
    private function ensureClassNameIsAvailable(string $className, int $superiorId, ?int $ignoreId = null): void
    {
        $exists = NavigationClassEntity::query()
            ->where('nav_class_name', $className)
            ->where('nav_superior_id', $superiorId)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'nav_class_name' => '同级分类下已存在同名导航分类：'.$className,
            ]);
        }
    }

    /**
     * 校验导航名称与导航编码是否重复
     *
     * @throws ValidationException
     */
    private function ensureNavIsAvailable(string $name, ?string $code, ?int $ignoreId = null): void
    {
        $nameExists = NavigationEntity::query()
            ->where('nav_name', $name)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($nameExists) {
            throw ValidationException::withMessages([
                'nav_name' => '导航名称已存在：'.$name,
            ]);
        }

        if ($code === null || $code === '') {
            return;
        }

        $codeExists = NavigationEntity::query()
            ->where('nav_code', $code)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($codeExists) {
            throw ValidationException::withMessages([
                'nav_code' => '导航编码已存在：'.$code,
            ]);
        }
    }
}
