<?php

/**
 * File Name: ContentServer.php
 * Project Name: ocmsapi
 * Author: johnny
 * Created Date: 2026/12/31
 * Description: 内容业务逻辑
 */

namespace App\Http\Controllers\ocms\Server;

use App\Http\Controllers\ocms\Entity\ContentClassEntity;
use App\Http\Controllers\ocms\Entity\ContentEntity;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/**
 * 内容模块业务逻辑
 *
 * 统一使用 new / set / get / del 作为方法入口，新增与更新均包含基础重复数据校验；
 * 列表查询统一分页（page 默认 1，size 默认 10），单条查询走 *Target 方法并联表关联信息
 */
class ContentServer extends BaseServer
{
    /**
     * 新增内容分类
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException 同级分类下分类名称重复
     */
    public function newClass(array $attributes): ContentClassEntity
    {
        $this->ensureClassNameIsAvailable(
            (string) $attributes['co_class_name'],
            $attributes['co_superior_id'] ?? null,
        );

        return ContentClassEntity::create($attributes);
    }

    /**
     * 修改内容分类
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException 同级分类下分类名称重复
     */
    public function setClass(int $id, array $attributes): ContentClassEntity
    {
        $class = ContentClassEntity::findOrFail($id);

        $this->ensureClassNameIsAvailable(
            (string) ($attributes['co_class_name'] ?? $class->co_class_name),
            $attributes['co_superior_id'] ?? $class->co_superior_id,
            $class->id,
        );

        $class->fill($attributes)->save();

        return $class;
    }

    /**
     * 查询内容分类（分页列表）
     *
     * @param  array{co_affiliated_id?: int|string, co_superior_id?: int|string, keyword?: string, page?: int|string, size?: int|string}  $filters
     * @return LengthAwarePaginator<int, ContentClassEntity>
     */
    public function getClass(array $filters = []): LengthAwarePaginator
    {
        return ContentClassEntity::query()
            ->when(isset($filters['co_affiliated_id']), fn ($query) => $query->where('co_affiliated_id', $filters['co_affiliated_id']))
            ->when(isset($filters['co_superior_id']), fn ($query) => $query->where('co_superior_id', $filters['co_superior_id']))
            ->when(! empty($filters['keyword']), fn ($query) => $query->where('co_class_name', 'like', '%'.$filters['keyword'].'%'))
            ->orderBy('co_class_order')
            ->orderBy('id')
            ->paginate(
                perPage: $this->resolvePageSize($filters),
                page: $this->resolvePage($filters),
            );
    }

    /**
     * 查询单个内容分类
     */
    public function getClassTarget(int $id): ContentClassEntity
    {
        return ContentClassEntity::findOrFail($id);
    }

    /**
     * 删除内容分类
     */
    public function delClass(int $id): bool
    {
        return ContentClassEntity::query()->whereKey($id)->delete() > 0;
    }

    /**
     * 新增内容
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException 同一分类下文章标题重复
     */
    public function newContent(array $attributes): ContentEntity
    {
        $this->ensureContentTitleIsAvailable(
            (string) $attributes['oc_title'],
            $attributes['oc_class_id'] ?? null,
        );

        return ContentEntity::create($attributes);
    }

    /**
     * 修改内容
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException 同一分类下文章标题重复
     */
    public function setContent(int $id, array $attributes): ContentEntity
    {
        $content = ContentEntity::findOrFail($id);

        $this->ensureContentTitleIsAvailable(
            (string) ($attributes['oc_title'] ?? $content->oc_title),
            $attributes['oc_class_id'] ?? $content->oc_class_id,
            $content->id,
        );

        $content->fill($attributes)->save();

        return $content;
    }

    /**
     * 查询内容（分页列表）
     *
     * @param  array{oc_class_id?: int|string, oc_article_type?: string, keyword?: string, page?: int|string, size?: int|string}  $filters
     * @return LengthAwarePaginator<int, ContentEntity>
     */
    public function getContent(array $filters = []): LengthAwarePaginator
    {
        return ContentEntity::query()
            ->when(isset($filters['oc_class_id']), fn ($query) => $query->where('oc_class_id', $filters['oc_class_id']))
            ->when(isset($filters['oc_article_type']), fn ($query) => $query->where('oc_article_type', $filters['oc_article_type']))
            ->when(! empty($filters['keyword']), fn ($query) => $query->where('oc_title', 'like', '%'.$filters['keyword'].'%'))
            ->orderByDesc('id')
            ->paginate(
                perPage: $this->resolvePageSize($filters),
                page: $this->resolvePage($filters),
            );
    }

    /**
     * 查询单条内容（联表：所属分类、作者信息）
     */
    public function getContentTarget(int $id): ContentEntity
    {
        return ContentEntity::query()
            ->with(['classInfo', 'author'])
            ->findOrFail($id);
    }

    /**
     * 删除内容
     */
    public function delContent(int $id): bool
    {
        return ContentEntity::query()->whereKey($id)->delete() > 0;
    }

    /**
     * 校验同级分类下的分类名称是否重复
     *
     * @throws ValidationException
     */
    private function ensureClassNameIsAvailable(string $className, ?int $superiorId, ?int $ignoreId = null): void
    {
        $exists = ContentClassEntity::query()
            ->where('co_class_name', $className)
            ->where('co_superior_id', $superiorId)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'co_class_name' => '同级分类下已存在同名分类：'.$className,
            ]);
        }
    }

    /**
     * 校验同一分类下的文章标题是否重复
     *
     * @throws ValidationException
     */
    private function ensureContentTitleIsAvailable(string $title, ?int $classId, ?int $ignoreId = null): void
    {
        $exists = ContentEntity::query()
            ->where('oc_title', $title)
            ->where('oc_class_id', $classId)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'oc_title' => '当前分类下已存在相同标题的内容：'.$title,
            ]);
        }
    }
}
