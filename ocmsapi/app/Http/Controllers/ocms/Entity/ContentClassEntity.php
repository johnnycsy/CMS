<?php

/**
 * File Name: ContentClassEntity.php
 * Project Name: ocmsapi
 * Author: johnny
 * Created Date: 2026/12/31
 * Description: 内容分类实体
 */

namespace App\Http\Controllers\ocms\Entity;

/**
 * 文章/内容分类（os_content_class）
 */
class ContentClassEntity extends BaseEntity
{
    /**
     * 数据表名称
     *
     * @var string
     */
    protected $table = 'os_content_class';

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
        'co_class_name',
        'co_class_order',
        'co_affiliated_id',
        'co_superior_id',
    ];
}
