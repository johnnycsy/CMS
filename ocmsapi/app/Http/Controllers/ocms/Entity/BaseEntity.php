<?php

/**
 * File Name: BaseEntity.php
 * Project Name: ocmsapi
 * Author: johnny
 * Created Date: 2026/12/31
 * Description: 实体基类
 */

namespace App\Http\Controllers\ocms\Entity;

use Illuminate\Database\Eloquent\Model;

/**
 * ocms 实体基类
 *
 * 所有 ocms 数据表统一使用 create_time / update_time 作为时间字段
 */
abstract class BaseEntity extends Model
{
    /**
     * 创建时间字段名
     */
    public const CREATED_AT = 'create_time';

    /**
     * 更新时间字段名
     */
    public const UPDATED_AT = 'update_time';

    /**
     * 获取需要转换类型的属性
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'create_time' => 'datetime',
            'update_time' => 'datetime',
        ];
    }
}
