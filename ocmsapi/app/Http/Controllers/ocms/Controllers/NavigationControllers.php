<?php

/**
 * File Name: NavigationControllers.php
 * Project Name: ocmsapi
 * Author: johnny
 * Created Date: 2026/12/31
 * Description: 导航接口入口
 */

namespace App\Http\Controllers\ocms\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ocms\Server\NavigationServer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 导航模块接口入口
 *
 * 统一使用 new / set / get / del 作为方法入口命名
 */
class NavigationControllers extends Controller
{
    public function __construct(private readonly NavigationServer $navigationServer) {}

    /**
     * 新增导航分类
     */
    public function NewClass(Request $request): JsonResponse
    {
        $attributes = $request->validate([
            'nav_class_name' => ['required', 'string', 'max:255'],
            'nav_affiliated_id' => ['nullable', 'integer'],
            'nav_superior_id' => ['nullable', 'integer'],
            'nav_order_nums' => ['nullable', 'integer'],
            'oc_notes' => ['nullable', 'string', 'max:255'],
            'oc_des' => ['nullable', 'string', 'max:255'],
            'oc_taps' => ['nullable', 'string', 'max:255'],
            'guid' => ['nullable', 'integer'],
        ]);

        return response()->json($this->navigationServer->newClass($attributes), 201);
    }

    /**
     * 修改导航分类
     */
    public function SetClass(Request $request): JsonResponse
    {
        $attributes = $request->validate([
            'id' => ['required', 'integer'],
            'nav_class_name' => ['sometimes', 'required', 'string', 'max:255'],
            'nav_affiliated_id' => ['sometimes', 'nullable', 'integer'],
            'nav_superior_id' => ['sometimes', 'nullable', 'integer'],
            'nav_order_nums' => ['sometimes', 'nullable', 'integer'],
            'oc_notes' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_des' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_taps' => ['sometimes', 'nullable', 'string', 'max:255'],
            'guid' => ['sometimes', 'nullable', 'integer'],
        ]);

        $classId = (int) $attributes['id'];
        unset($attributes['id']);

        return response()->json($this->navigationServer->setClass($classId, $attributes));
    }

    /**
     * 查询导航分类（分页列表）
     */
    public function GetClass(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'nav_affiliated_id' => ['sometimes', 'integer'],
            'nav_superior_id' => ['sometimes', 'integer'],
            'keyword' => ['sometimes', 'string', 'max:255'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'size' => ['sometimes', 'integer', 'min:10', 'max:100'],
        ]);

        return response()->json($this->navigationServer->getClass($filters));
    }

    /**
     * 查询单个导航分类
     */
    public function GetClassTarget(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        return response()->json($this->navigationServer->getClassTarget((int) $validated['id']));
    }

    /**
     * 删除导航分类
     */
    public function DelClass(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        return response()->json(['deleted' => $this->navigationServer->delClass((int) $validated['id'])]);
    }

    /**
     * 新增导航
     */
    public function NewNav(Request $request): JsonResponse
    {
        $attributes = $request->validate([
            'nav_name' => ['required', 'string', 'max:255'],
            'nav_icon' => ['nullable', 'string', 'max:255'],
            'nav_code' => ['nullable', 'string', 'max:255'],
            'nav_url' => ['nullable', 'string', 'max:255'],
            'nav_target' => ['nullable', 'string', 'max:255'],
            'nav_order' => ['nullable', 'integer'],
            'nav_visible' => ['nullable', 'integer'],
            'oc_notes' => ['nullable', 'string', 'max:255'],
            'oc_des' => ['nullable', 'string', 'max:255'],
            'oc_taps' => ['nullable', 'string', 'max:255'],
            'guid' => ['nullable', 'integer'],
        ]);

        return response()->json($this->navigationServer->newNav($attributes), 201);
    }

    /**
     * 修改导航
     */
    public function SetNav(Request $request): JsonResponse
    {
        $attributes = $request->validate([
            'id' => ['required', 'integer'],
            'nav_name' => ['sometimes', 'required', 'string', 'max:255'],
            'nav_icon' => ['sometimes', 'nullable', 'string', 'max:255'],
            'nav_code' => ['sometimes', 'nullable', 'string', 'max:255'],
            'nav_url' => ['sometimes', 'nullable', 'string', 'max:255'],
            'nav_target' => ['sometimes', 'nullable', 'string', 'max:255'],
            'nav_order' => ['sometimes', 'nullable', 'integer'],
            'nav_visible' => ['sometimes', 'nullable', 'integer'],
            'oc_notes' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_des' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_taps' => ['sometimes', 'nullable', 'string', 'max:255'],
            'guid' => ['sometimes', 'nullable', 'integer'],
        ]);

        $navId = (int) $attributes['id'];
        unset($attributes['id']);

        return response()->json($this->navigationServer->setNav($navId, $attributes));
    }

    /**
     * 查询导航（分页列表）
     */
    public function GetNav(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'nav_code' => ['sometimes', 'string', 'max:255'],
            'nav_visible' => ['sometimes', 'integer'],
            'keyword' => ['sometimes', 'string', 'max:255'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'size' => ['sometimes', 'integer', 'min:10', 'max:100'],
        ]);

        return response()->json($this->navigationServer->getNav($filters));
    }

    /**
     * 查询单个导航
     */
    public function GetNavTarget(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        return response()->json($this->navigationServer->getNavTarget((int) $validated['id']));
    }

    /**
     * 删除导航
     */
    public function DelNav(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        return response()->json(['deleted' => $this->navigationServer->delNav((int) $validated['id'])]);
    }
}
