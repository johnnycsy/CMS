<?php

/**
 * File Name: ContentControllers.php
 * Project Name: ocmsapi
 * Author: johnny
 * Created Date: 2026/12/31
 * Description: 内容接口入口
 */

namespace App\Http\Controllers\ocms\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ocms\Server\ContentServer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 内容模块接口入口
 *
 * 统一使用 new / set / get / del 作为方法入口命名
 */
class ContentControllers extends Controller
{
    public function __construct(private readonly ContentServer $contentServer) {}

    /**
     * 新增内容分类
     */
    public function NewClass(Request $request): JsonResponse
    {
        $attributes = $request->validate([
            'co_class_name' => ['required', 'string', 'max:255'],
            'co_class_order' => ['nullable', 'string', 'max:255'],
            'co_affiliated_id' => ['nullable', 'integer'],
            'co_superior_id' => ['nullable', 'integer'],
            'oc_notes' => ['nullable', 'string', 'max:255'],
            'oc_des' => ['nullable', 'string', 'max:255'],
            'oc_taps' => ['nullable', 'string', 'max:255'],
            'guid' => ['nullable', 'integer'],
        ]);

        return response()->json($this->contentServer->newClass($attributes), 201);
    }

    /**
     * 修改内容分类
     */
    public function SetClass(Request $request): JsonResponse
    {
        $attributes = $request->validate([
            'id' => ['required', 'integer'],
            'co_class_name' => ['sometimes', 'required', 'string', 'max:255'],
            'co_class_order' => ['sometimes', 'nullable', 'string', 'max:255'],
            'co_affiliated_id' => ['sometimes', 'nullable', 'integer'],
            'co_superior_id' => ['sometimes', 'nullable', 'integer'],
            'oc_notes' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_des' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_taps' => ['sometimes', 'nullable', 'string', 'max:255'],
            'guid' => ['sometimes', 'nullable', 'integer'],
        ]);

        $classId = (int) $attributes['id'];
        unset($attributes['id']);

        return response()->json($this->contentServer->setClass($classId, $attributes));
    }

    /**
     * 查询内容分类（分页列表）
     */
    public function GetClass(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'co_affiliated_id' => ['sometimes', 'integer'],
            'co_superior_id' => ['sometimes', 'integer'],
            'keyword' => ['sometimes', 'string', 'max:255'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'size' => ['sometimes', 'integer', 'min:10', 'max:100'],
        ]);

        return response()->json($this->contentServer->getClass($filters));
    }

    /**
     * 查询单个内容分类
     */
    public function GetClassTarget(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        return response()->json($this->contentServer->getClassTarget((int) $validated['id']));
    }

    /**
     * 删除内容分类
     */
    public function DelClass(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        return response()->json(['deleted' => $this->contentServer->delClass((int) $validated['id'])]);
    }

    /**
     * 新增内容
     */
    public function NewContent(Request $request): JsonResponse
    {
        $attributes = $request->validate([
            'oc_title' => ['required', 'string', 'max:255'],
            'oc_subtitle' => ['nullable', 'string', 'max:255'],
            'oc_summary' => ['nullable', 'string', 'max:255'],
            'oc_content' => ['nullable', 'string'],
            'oc_cover_image' => ['nullable', 'string', 'max:255'],
            'oc_class_id' => ['nullable', 'integer'],
            'oc_article_type' => ['nullable', 'string', 'max:255'],
            'oc_source' => ['nullable', 'string', 'max:255'],
            'oc_source_url' => ['nullable', 'string', 'max:255'],
            'oc_userId' => ['nullable', 'integer'],
            'oc_published_at' => ['nullable', 'string', 'max:255'],
            'oc_notes' => ['nullable', 'string', 'max:255'],
            'oc_des' => ['nullable', 'string', 'max:255'],
            'oc_taps' => ['nullable', 'string', 'max:255'],
            'guid' => ['nullable', 'integer'],
        ]);

        return response()->json($this->contentServer->newContent($attributes), 201);
    }

    /**
     * 修改内容
     */
    public function SetContent(Request $request): JsonResponse
    {
        $attributes = $request->validate([
            'id' => ['required', 'integer'],
            'oc_title' => ['sometimes', 'required', 'string', 'max:255'],
            'oc_subtitle' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_summary' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_content' => ['sometimes', 'nullable', 'string'],
            'oc_cover_image' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_class_id' => ['sometimes', 'nullable', 'integer'],
            'oc_article_type' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_source' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_source_url' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_userId' => ['sometimes', 'nullable', 'integer'],
            'oc_published_at' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_notes' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_des' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_taps' => ['sometimes', 'nullable', 'string', 'max:255'],
            'guid' => ['sometimes', 'nullable', 'integer'],
        ]);

        $contentId = (int) $attributes['id'];
        unset($attributes['id']);

        return response()->json($this->contentServer->setContent($contentId, $attributes));
    }

    /**
     * 查询内容（分页列表）
     */
    public function GetContent(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'oc_class_id' => ['sometimes', 'integer'],
            'oc_article_type' => ['sometimes', 'string', 'max:255'],
            'keyword' => ['sometimes', 'string', 'max:255'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'size' => ['sometimes', 'integer', 'min:10', 'max:100'],
        ]);

        return response()->json($this->contentServer->getContent($filters));
    }

    /**
     * 查询单条内容（含所属分类与作者信息）
     */
    public function GetContentTarget(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        return response()->json($this->contentServer->getContentTarget((int) $validated['id']));
    }

    /**
     * 删除内容
     */
    public function DelContent(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        return response()->json(['deleted' => $this->contentServer->delContent((int) $validated['id'])]);
    }
}
