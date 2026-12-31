<?php

/**
 * File Name: NewControllers.php
 * Project Name: ocmsapi
 * Author: johnny
 * Created Date: 2026/12/31
 * Description: 新闻接口入口
 */

namespace App\Http\Controllers\ocms\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ocms\Server\NewServer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 新闻模块接口入口
 *
 * 统一使用 new / set / get / del 作为方法入口命名
 */
class NewControllers extends Controller
{
    public function __construct(private readonly NewServer $newServer) {}

    /**
     * 新增新闻分类
     */
    public function NewClass(Request $request): JsonResponse
    {
        $attributes = $request->validate([
            'new_class_name' => ['required', 'string', 'max:255'],
            'new_class_order' => ['nullable', 'string', 'max:255'],
            'new_affiliated_id' => ['nullable', 'integer'],
            'new_superior_id' => ['nullable', 'integer'],
            'oc_notes' => ['nullable', 'string', 'max:255'],
            'oc_des' => ['nullable', 'string', 'max:255'],
            'oc_taps' => ['nullable', 'string', 'max:255'],
            'guid' => ['nullable', 'integer'],
        ]);

        return response()->json($this->newServer->newClass($attributes), 201);
    }

    /**
     * 修改新闻分类
     */
    public function SetClass(Request $request): JsonResponse
    {
        $attributes = $request->validate([
            'id' => ['required', 'integer'],
            'new_class_name' => ['sometimes', 'required', 'string', 'max:255'],
            'new_class_order' => ['sometimes', 'nullable', 'string', 'max:255'],
            'new_affiliated_id' => ['sometimes', 'nullable', 'integer'],
            'new_superior_id' => ['sometimes', 'nullable', 'integer'],
            'oc_notes' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_des' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_taps' => ['sometimes', 'nullable', 'string', 'max:255'],
            'guid' => ['sometimes', 'nullable', 'integer'],
        ]);

        $classId = (int) $attributes['id'];
        unset($attributes['id']);

        return response()->json($this->newServer->setClass($classId, $attributes));
    }

    /**
     * 查询新闻分类（分页列表）
     */
    public function GetClass(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'new_affiliated_id' => ['sometimes', 'integer'],
            'new_superior_id' => ['sometimes', 'integer'],
            'keyword' => ['sometimes', 'string', 'max:255'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'size' => ['sometimes', 'integer', 'min:10', 'max:100'],
        ]);

        return response()->json($this->newServer->getClass($filters));
    }

    /**
     * 查询单个新闻分类
     */
    public function GetClassTarget(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        return response()->json($this->newServer->getClassTarget((int) $validated['id']));
    }

    /**
     * 删除新闻分类
     */
    public function DelClass(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        return response()->json(['deleted' => $this->newServer->delClass((int) $validated['id'])]);
    }

    /**
     * 新增新闻
     */
    public function NewInfo(Request $request): JsonResponse
    {
        $attributes = $request->validate([
            'new_title' => ['required', 'string', 'max:255'],
            'new_subtitle' => ['nullable', 'string', 'max:255'],
            'new_summary' => ['nullable', 'string', 'max:255'],
            'new_content' => ['nullable', 'string'],
            'new_cover_image' => ['nullable', 'string', 'max:255'],
            'new_class_id' => ['nullable', 'integer'],
            'new_article_type' => ['nullable', 'string', 'max:255'],
            'new_source' => ['nullable', 'string', 'max:255'],
            'new_source_url' => ['nullable', 'string', 'max:255'],
            'new_userId' => ['nullable', 'integer'],
            'new_published_at' => ['nullable', 'string', 'max:255'],
            'oc_notes' => ['nullable', 'string', 'max:255'],
            'oc_des' => ['nullable', 'string', 'max:255'],
            'oc_taps' => ['nullable', 'string', 'max:255'],
            'guid' => ['nullable', 'integer'],
        ]);

        return response()->json($this->newServer->newInfo($attributes), 201);
    }

    /**
     * 修改新闻
     */
    public function SetInfo(Request $request): JsonResponse
    {
        $attributes = $request->validate([
            'id' => ['required', 'integer'],
            'new_title' => ['sometimes', 'required', 'string', 'max:255'],
            'new_subtitle' => ['sometimes', 'nullable', 'string', 'max:255'],
            'new_summary' => ['sometimes', 'nullable', 'string', 'max:255'],
            'new_content' => ['sometimes', 'nullable', 'string'],
            'new_cover_image' => ['sometimes', 'nullable', 'string', 'max:255'],
            'new_class_id' => ['sometimes', 'nullable', 'integer'],
            'new_article_type' => ['sometimes', 'nullable', 'string', 'max:255'],
            'new_source' => ['sometimes', 'nullable', 'string', 'max:255'],
            'new_source_url' => ['sometimes', 'nullable', 'string', 'max:255'],
            'new_userId' => ['sometimes', 'nullable', 'integer'],
            'new_published_at' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_notes' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_des' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_taps' => ['sometimes', 'nullable', 'string', 'max:255'],
            'guid' => ['sometimes', 'nullable', 'integer'],
        ]);

        $infoId = (int) $attributes['id'];
        unset($attributes['id']);

        return response()->json($this->newServer->setInfo($infoId, $attributes));
    }

    /**
     * 查询新闻（分页列表）
     */
    public function GetInfo(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'new_class_id' => ['sometimes', 'integer'],
            'new_article_type' => ['sometimes', 'string', 'max:255'],
            'keyword' => ['sometimes', 'string', 'max:255'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'size' => ['sometimes', 'integer', 'min:10', 'max:100'],
        ]);

        return response()->json($this->newServer->getInfo($filters));
    }

    /**
     * 查询单条新闻（含所属分类与作者信息）
     */
    public function GetInfoTarget(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        return response()->json($this->newServer->getInfoTarget((int) $validated['id']));
    }

    /**
     * 删除新闻
     */
    public function DelInfo(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        return response()->json(['deleted' => $this->newServer->delInfo((int) $validated['id'])]);
    }
}
