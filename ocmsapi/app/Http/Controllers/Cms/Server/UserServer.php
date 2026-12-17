<?php

namespace App\Http\Controllers\Cms\Server;

use App\Models\Cms\CmsUser;
use App\Models\Cms\UserOauth;
use Illuminate\Database\Eloquent\Model;

/**
 * 用户模块业务服务。
 *
 * 管理核心用户信息与第三方系统登入账号的数据读写。
 */
class UserServer extends CrudServer
{
    /** @var array<string, class-string<Model>> */
    protected array $resources = [
        'cms-users' => CmsUser::class,
        'user-oauths' => UserOauth::class,
    ];

    /** @var array<string, array<string, string>> */
    protected array $rules = [
        'cms-users' => [
            'user_id' => 'required|integer',
            'username' => 'required|string|max:64',
            'real_name' => 'nullable|string|max:64',
            'avatar' => 'nullable|string|max:255',
            'gender' => 'integer|in:0,1,2',
            'birthday' => 'nullable|date',
            'mobile' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'member_level' => 'integer|min:1',
            'points' => 'integer|min:0',
            'growth_value' => 'integer|min:0',
            'balance' => 'numeric|min:0',
            'order_count' => 'integer|min:0',
            'total_amount' => 'numeric|min:0',
            'register_source' => 'string|max:30',
            'status' => 'boolean',
            'is_verified' => 'boolean',
            'last_login_at' => 'nullable|date',
        ],
        'user-oauths' => [
            'user_id' => 'required|integer',
            'provider' => 'required|string|max:30',
            'openid' => 'required|string|max:128',
            'unionid' => 'nullable|string|max:128',
            'nickname' => 'nullable|string|max:100',
            'avatar' => 'nullable|string|max:255',
            'access_token' => 'nullable|string|max:255',
            'refresh_token' => 'nullable|string|max:255',
            'token_expires_at' => 'nullable|date',
            'scope' => 'nullable|string|max:255',
            'status' => 'boolean',
        ],
    ];

    /** @var array<string, string> */
    protected array $labels = [
        'cms-users' => '核心用户',
        'user-oauths' => '第三方登入',
    ];
}
