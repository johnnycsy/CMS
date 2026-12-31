<?php

/**
 * File Name: NewEntity.php
 * Project Name: ocmsapi
 * Author: johnny
 * Created Date: 2026/12/31
 * Description: 新闻实体
 */

namespace App\Http\Controllers\ocms\Entity;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 新闻（os_new）
 */
class NewEntity extends BaseEntity
{
    /**
     * 数据表名称
     *
     * @var string
     */
    protected $table = 'os_new';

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
        'new_title',
        'new_subtitle',
        'new_summary',
        'new_content',
        'new_cover_image',
        'new_class_id',
        'new_article_type',
        'new_source',
        'new_source_url',
        'new_userId',
        'new_published_at',
    ];

    /**
     * 所属分类
     */
    public function classInfo(): BelongsTo
    {
        return $this->belongsTo(NewClassEntity::class, 'new_class_id');
    }

    /**
     * 作者信息
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(UserEntity::class, 'new_userId');
    }
}
