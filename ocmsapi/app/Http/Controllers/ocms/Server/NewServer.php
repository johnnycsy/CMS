<?php

/**
 * File Name: NewServer.php
 * Project Name: ocmsapi
 * Author: johnny
 * Created Date: 2026/12/31
 * Description: 新闻业务逻辑
 */

namespace App\Http\Controllers\ocms\Server;

use App\Http\Controllers\ocms\Entity\NewClassEntity;
use App\Http\Controllers\ocms\Entity\NewEntity;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/**
 * 新闻模块业务逻辑
 *
 * 统一使用 new / set / get / del 作为方法入口，新增与更新均包含基础重复数据校验；
 * 列表查询统一分页（page 默认 1，size 默认 10），单条查询走 *Target 方法并联表关联信息
 */
class NewServer extends BaseServer
{
    /**
     * 新增新闻分类
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException 同级分类下分类名称重复
     */
    public function newClass(array $attributes): NewClassEntity
    {
        $this->ensureClassNameIsAvailable(
            (string) $attributes['new_class_name'],
            $attributes['new_superior_id'] ?? null,
        );

        return NewClassEntity::create($attributes);
    }

    /**
     * 修改新闻分类
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException 同级分类下分类名称重复
     */
    public function setClass(int $id, array $attributes): NewClassEntity
    {
        $class = NewClassEntity::findOrFail($id);

        $this->ensureClassNameIsAvailable(
            (string) ($attributes['new_class_name'] ?? $class->new_class_name),
            $attributes['new_superior_id'] ?? $class->new_superior_id,
            $class->id,
        );

        $class->fill($attributes)->save();

        return $class;
    }

    /**
     * 查询新闻分类（分页列表）
     *
     * @param  array{new_affiliated_id?: int|string, new_superior_id?: int|string, keyword?: string, page?: int|string, size?: int|string}  $filters
     * @return LengthAwarePaginator<int, NewClassEntity>
     */
    public function getClass(array $filters = []): LengthAwarePaginator
    {
        return NewClassEntity::query()
            ->when(isset($filters['new_affiliated_id']), fn ($query) => $query->where('new_affiliated_id', $filters['new_affiliated_id']))
            ->when(isset($filters['new_superior_id']), fn ($query) => $query->where('new_superior_id', $filters['new_superior_id']))
            ->when(! empty($filters['keyword']), fn ($query) => $query->where('new_class_name', 'like', '%'.$filters['keyword'].'%'))
            ->orderBy('new_class_order')
            ->orderBy('id')
            ->paginate(
                perPage: $this->resolvePageSize($filters),
                page: $this->resolvePage($filters),
            );
    }

    /**
     * 查询单个新闻分类
     */
    public function getClassTarget(int $id): NewClassEntity
    {
        return NewClassEntity::findOrFail($id);
    }

    /**
     * 删除新闻分类
     */
    public function delClass(int $id): bool
    {
        return NewClassEntity::query()->whereKey($id)->delete() > 0;
    }

    /**
     * 新增新闻
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException 同一分类下新闻标题重复
     */
    public function newInfo(array $attributes): NewEntity
    {
        $this->ensureTitleIsAvailable(
            (string) $attributes['new_title'],
            $attributes['new_class_id'] ?? null,
        );

        return NewEntity::create($attributes);
    }

    /**
     * 修改新闻
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException 同一分类下新闻标题重复
     */
    public function setInfo(int $id, array $attributes): NewEntity
    {
        $info = NewEntity::findOrFail($id);

        $this->ensureTitleIsAvailable(
            (string) ($attributes['new_title'] ?? $info->new_title),
            $attributes['new_class_id'] ?? $info->new_class_id,
            $info->id,
        );

        $info->fill($attributes)->save();

        return $info;
    }

    /**
     * 查询新闻（分页列表）
     *
     * @param  array{new_class_id?: int|string, new_article_type?: string, keyword?: string, page?: int|string, size?: int|string}  $filters
     * @return LengthAwarePaginator<int, NewEntity>
     */
    public function getInfo(array $filters = []): LengthAwarePaginator
    {
        return NewEntity::query()
            ->when(isset($filters['new_class_id']), fn ($query) => $query->where('new_class_id', $filters['new_class_id']))
            ->when(isset($filters['new_article_type']), fn ($query) => $query->where('new_article_type', $filters['new_article_type']))
            ->when(! empty($filters['keyword']), fn ($query) => $query->where('new_title', 'like', '%'.$filters['keyword'].'%'))
            ->orderByDesc('id')
            ->paginate(
                perPage: $this->resolvePageSize($filters),
                page: $this->resolvePage($filters),
            );
    }

    /**
     * 查询单条新闻（联表：所属分类、作者信息）
     */
    public function getInfoTarget(int $id): NewEntity
    {
        return NewEntity::query()
            ->with(['classInfo', 'author'])
            ->findOrFail($id);
    }

    /**
     * 删除新闻
     */
    public function delInfo(int $id): bool
    {
        return NewEntity::query()->whereKey($id)->delete() > 0;
    }

    /**
     * 校验同级分类下的分类名称是否重复
     *
     * @throws ValidationException
     */
    private function ensureClassNameIsAvailable(string $className, ?int $superiorId, ?int $ignoreId = null): void
    {
        $exists = NewClassEntity::query()
            ->where('new_class_name', $className)
            ->where('new_superior_id', $superiorId)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'new_class_name' => '同级分类下已存在同名分类：'.$className,
            ]);
        }
    }

    /**
     * 校验同一分类下的新闻标题是否重复
     *
     * @throws ValidationException
     */
    private function ensureTitleIsAvailable(string $title, ?int $classId, ?int $ignoreId = null): void
    {
        $exists = NewEntity::query()
            ->where('new_title', $title)
            ->where('new_class_id', $classId)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'new_title' => '当前分类下已存在相同标题的新闻：'.$title,
            ]);
        }
    }
}
