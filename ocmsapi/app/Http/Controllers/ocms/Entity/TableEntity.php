<?php

/**
 * File Name: TableEntity.php
 * Project Name: ocmsapi
 * Author: johnny
 * Created Date: 2026/12/31
 * Description: 通用表实体
 */

namespace App\Http\Controllers\ocms\Entity;

/**
 * 通用表（os_table）
 */
class TableEntity extends BaseEntity
{
    /**
     * 数据表名称
     *
     * @var string
     */
    protected $table = 'os_table';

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
    ];
}
