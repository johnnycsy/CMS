<?php

/**
 * File Name: UserControllers.php
 * Project Name: ocmsapi
 * Author: johnny
 * Created Date: 2026/12/31
 * Description: 用户接口入口
 */

namespace App\Http\Controllers\ocms\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ocms\Server\UserServer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 用户模块接口入口
 *
 * 统一使用 new / set / get / del 作为方法入口命名
 */
class UserControllers extends Controller
{
    public function __construct(private readonly UserServer $userServer) {}

    /**
     * 新增用户
     */
    public function NewUser(Request $request): JsonResponse
    {
        $attributes = $request->validate([
            'user_name' => ['required', 'string', 'max:255'],
            'user_code' => ['nullable', 'string', 'max:255'],
            'nick_name' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:1024'],
            'usr_sex' => ['nullable', 'string', 'max:255'],
            'date_birth' => ['nullable', 'date'],
            'usr_des' => ['nullable', 'string', 'max:255'],
            'usr_taps' => ['nullable', 'string', 'max:255'],
            'usr_personality' => ['nullable', 'string', 'max:255'],
            'oc_notes' => ['nullable', 'string', 'max:255'],
            'oc_des' => ['nullable', 'string', 'max:255'],
            'oc_taps' => ['nullable', 'string', 'max:255'],
            'guid' => ['nullable', 'integer'],
        ]);

        return response()->json($this->userServer->newUser($attributes), 201);
    }

    /**
     * 修改用户
     */
    public function SetUser(Request $request): JsonResponse
    {
        $attributes = $request->validate([
            'id' => ['required', 'integer'],
            'user_name' => ['sometimes', 'required', 'string', 'max:255'],
            'user_code' => ['sometimes', 'nullable', 'string', 'max:255'],
            'nick_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'password' => ['sometimes', 'required', 'string', 'max:1024'],
            'usr_sex' => ['sometimes', 'nullable', 'string', 'max:255'],
            'date_birth' => ['sometimes', 'nullable', 'date'],
            'usr_des' => ['sometimes', 'nullable', 'string', 'max:255'],
            'usr_taps' => ['sometimes', 'nullable', 'string', 'max:255'],
            'usr_personality' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_notes' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_des' => ['sometimes', 'nullable', 'string', 'max:255'],
            'oc_taps' => ['sometimes', 'nullable', 'string', 'max:255'],
            'guid' => ['sometimes', 'nullable', 'integer'],
        ]);

        $userId = (int) $attributes['id'];
        unset($attributes['id']);

        return response()->json($this->userServer->setUser($userId, $attributes));
    }

    /**
     * 查询用户（分页列表）
     */
    public function GetUser(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'user_code' => ['sometimes', 'string', 'max:255'],
            'keyword' => ['sometimes', 'string', 'max:255'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'size' => ['sometimes', 'integer', 'min:10', 'max:100'],
        ]);

        return response()->json($this->userServer->getUser($filters));
    }

    /**
     * 查询单个用户
     */
    public function GetUserTarget(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        return response()->json($this->userServer->getUserTarget((int) $validated['id']));
    }

    /**
     * 删除用户
     */
    public function DelUser(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        return response()->json(['deleted' => $this->userServer->delUser((int) $validated['id'])]);
    }
}
