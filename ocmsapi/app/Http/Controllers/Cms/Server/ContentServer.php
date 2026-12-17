<?php

namespace App\Http\Controllers\Cms\Server;

use App\Models\Cms\ArticleCategory;
use App\Models\Cms\ImageCompressConfig;
use App\Models\Cms\NavigationCategory;
use App\Models\Cms\NewsCategory;
use Illuminate\Database\Eloquent\Model;

/**
 * 内容分类模块业务服务。
 *
 * 管理导航分类、新闻分类、文章分类与图片无损压缩配置的数据读写。
 */
class ContentServer extends CrudServer
{
    /** @var array<string, class-string<Model>> */
    protected array $resources = [
        'navigation-categories' => NavigationCategory::class,
        'news-categories' => NewsCategory::class,
        'article-categories' => ArticleCategory::class,
        'image-compress-configs' => ImageCompressConfig::class,
    ];

    /** @var array<string, array<string, string>> */
    protected array $rules = [
        'navigation-categories' => [
            'name' => 'required|string|max:100',
            'parent_id' => 'nullable|integer',
            'path' => 'sometimes|string|max:500',
            'level' => 'integer|min:1',
            'alias' => 'nullable|string|max:100',
            'icon' => 'nullable|string|max:255',
            'link_url' => 'nullable|string|max:500',
            'target' => 'in:_self,_blank',
            'sort' => 'integer',
            'is_show' => 'boolean',
            'status' => 'boolean',
        ],
        'news-categories' => [
            'name' => 'required|string|max:100',
            'parent_id' => 'nullable|integer',
            'path' => 'sometimes|string|max:500',
            'level' => 'integer|min:1',
            'cover_image' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:500',
            'sort' => 'integer',
            'status' => 'boolean',
        ],
        'article-categories' => [
            'name' => 'required|string|max:100',
            'parent_id' => 'nullable|integer',
            'path' => 'sometimes|string|max:500',
            'level' => 'integer|min:1',
            'alias' => 'nullable|string|max:100',
            'cover_image' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:500',
            'sort' => 'integer',
            'status' => 'boolean',
        ],
        'image-compress-configs' => [
            'name' => 'required|string|max:100',
            'driver' => 'required|string|max:50',
            'api_key' => 'nullable|string|max:255',
            'api_secret' => 'nullable|string|max:255',
            'is_lossless' => 'boolean',
            'compression_level' => 'integer|min:0|max:9',
            'max_width' => 'integer|min:0',
            'max_height' => 'integer|min:0',
            'output_format' => 'in:auto,jpg,png,webp',
            'convert_webp' => 'boolean',
            'preserve_metadata' => 'boolean',
            'status' => 'boolean',
        ],
    ];

    /** @var array<string, string> */
    protected array $labels = [
        'navigation-categories' => '导航分类',
        'news-categories' => '新闻分类',
        'article-categories' => '文章分类',
        'image-compress-configs' => '图片压缩配置',
    ];
}
