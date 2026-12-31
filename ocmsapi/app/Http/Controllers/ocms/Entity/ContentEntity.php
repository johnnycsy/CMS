<?php

/**
 * File Name: ContentEntity.php
 * Project Name: ocmsapi
 * Author: johnny
 * Created Date: 2026/12/31
 * Description: 内容实体
 */

namespace App\Http\Controllers\ocms\Entity;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 文章/内容（os_content）
 */
class ContentEntity extends BaseEntity
{
    /**
     * 数据表名称
     *
     * @var string
     */
    protected $table = 'os_content';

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
        'oc_title',
        'oc_subtitle',
        'oc_summary',
        'oc_content',
        'oc_cover_image',
        'oc_class_id',
        'oc_article_type',
        'oc_source',
        'oc_source_url',
        'oc_userId',
        'oc_published_at',
    ];

    /**
     * 所属分类
     */
    public function classInfo(): BelongsTo
    {
        return $this->belongsTo(ContentClassEntity::class, 'oc_class_id');
    }

    /**
     * 作者信息
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(UserEntity::class, 'oc_userId');
    }
}
