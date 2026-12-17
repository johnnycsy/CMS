<?php

namespace App\Http\Controllers\Cms\Server;

use App\Models\Cms\SystemConfig;
use App\Models\Cms\WebmasterContact;
use Illuminate\Database\Eloquent\Model;

/**
 * 系统配置模块业务服务。
 *
 * 管理系统初始化安装配置与站长联络方式配置的数据读写。
 */
class SystemServer extends CrudServer
{
    /** @var array<string, class-string<Model>> */
    protected array $resources = [
        'system-configs' => SystemConfig::class,
        'webmaster-contacts' => WebmasterContact::class,
    ];

    /** @var array<string, array<string, string>> */
    protected array $rules = [
        'system-configs' => [
            'config_group' => 'required|string|max:50',
            'config_key' => 'required|string|max:100',
            'config_value' => 'nullable|string',
            'config_type' => 'in:string,int,float,bool,json',
            'description' => 'nullable|string|max:255',
            'is_system' => 'boolean',
            'sort' => 'integer',
        ],
        'webmaster-contacts' => [
            'contact_type' => 'required|string|max:30',
            'contact_value' => 'required|string|max:255',
            'label' => 'nullable|string|max:50',
            'qrcode' => 'nullable|string|max:255',
            'sort' => 'integer',
            'is_show' => 'boolean',
            'status' => 'boolean',
        ],
    ];

    /** @var array<string, string> */
    protected array $labels = [
        'system-configs' => '系统配置',
        'webmaster-contacts' => '站长联络方式',
    ];
}
