<?php

/**
 * File Name: NavigationEntity.php
 * Project Name: ocmsapi
 * Author: johnny
 * Created Date: 2026/12/31
 * Description: 导航实体
 */

namespace App\Http\Controllers\ocms\Entity;

/**
 * 导航（os_navigation）
 */
class NavigationEntity extends BaseEntity
{
    /**
     * 数据表名称
     *
     * @var string
     */
    protected $table = 'os_navigation';

    /**
     * 允许批量赋值的字段
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'guid',
        'oc_notes',
        'oc_des',
        'oc_taps',
        'nav_name',
        'nav_icon',
        'nav_code',
        'nav_url',
        'nav_target',
        'nav_order',
        'nav_visible',
    ];
}
