<?php

/**
 * File Name: NewClassEntity.php
 * Project Name: ocmsapi
 * Author: johnny
 * Created Date: 2026/12/31
 * Description: 新闻分类实体
 */

namespace App\Http\Controllers\ocms\Entity;

/**
 * 新闻分类（os_new_class）
 */
class NewClassEntity extends BaseEntity
{
    /**
     * 数据表名称
     *
     * @var string
     */
    protected $table = 'os_new_class';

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
        'new_class_name',
        'new_class_order',
        'new_affiliated_id',
        'new_superior_id',
    ];
}
