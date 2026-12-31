<?php

/**
 * File Name: UserEntity.php
 * Project Name: ocmsapi
 * Author: johnny
 * Created Date: 2026/12/31
 * Description: 用户实体
 */

namespace App\Http\Controllers\ocms\Entity;

/**
 * 用户帐号（os_user）
 */
class UserEntity extends BaseEntity
{
    /**
     * 数据表名称
     *
     * @var string
     */
    protected $table = 'os_user';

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
        'user_name',
        'user_code',
        'nick_name',
        'password',
        'usr_sex',
        'date_birth',
        'usr_des',
        'usr_taps',
        'usr_personality',
    ];

    /**
     * 序列化时隐藏的字段
     *
     * @var array<int, string>
     */
    protected $hidden = ['password'];

    /**
     * 获取需要转换类型的属性
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            ...parent::casts(),
            'password' => 'hashed',
            'date_birth' => 'datetime',
        ];
    }
}
