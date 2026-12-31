<?php

/**
 * File Name: NavigationClassEntity.php
 * Project Name: ocmsapi
 * Author: johnny
 * Created Date: 2026/12/31
 * Description: 导航分类实体
 */

namespace App\Http\Controllers\ocms\Entity;

/**
 * 导航分类（os_navigation_class）
 */
class NavigationClassEntity extends BaseEntity
{
    /**
     * 数据表名称
     *
     * @var string
     */
    protected $table = 'os_navigation_class';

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
        'nav_class_name',
        'nav_affiliated_id',
        'nav_superior_id',
        'nav_order_nums',
    ];
}
