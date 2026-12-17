<?php

namespace App\Http\Controllers\Cms\Server;

use App\Models\Cms\Product;
use App\Models\Cms\ProductCategory;
use App\Models\Cms\ProductSku;
use App\Models\Cms\ProductSpec;
use App\Models\Cms\ProductSpecValue;
use Illuminate\Database\Eloquent\Model;

/**
 * 商品模块业务服务。
 *
 * 管理商品分类、商品信息、规格组、规格值与商品 SKU 的数据读写。
 */
class ProductServer extends CrudServer
{
    /** @var array<string, class-string<Model>> */
    protected array $resources = [
        'product-categories' => ProductCategory::class,
        'products' => Product::class,
        'product-specs' => ProductSpec::class,
        'product-spec-values' => ProductSpecValue::class,
        'product-skus' => ProductSku::class,
    ];

    /** @var array<string, array<string, string>> */
    protected array $rules = [
        'product-categories' => [
            'name' => 'required|string|max:100',
            'parent_id' => 'nullable|integer',
            'path' => 'sometimes|string|max:500',
            'level' => 'integer|min:1',
            'alias' => 'nullable|string|max:100',
            'cover_image' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:500',
            'sort' => 'integer',
            'is_show' => 'boolean',
            'status' => 'boolean',
        ],
        'products' => [
            'category_id' => 'required|integer',
            'product_no' => 'required|string|max:64',
            'name' => 'required|string|max:200',
            'sub_title' => 'nullable|string|max:300',
            'cover_image' => 'nullable|string|max:255',
            'images' => 'nullable|array',
            'detail' => 'nullable|string',
            'min_price' => 'numeric|min:0',
            'max_price' => 'numeric|min:0',
            'market_price' => 'numeric|min:0',
            'total_stock' => 'integer|min:0',
            'sales' => 'integer|min:0',
            'unit' => 'string|max:20',
            'weight' => 'numeric|min:0',
            'is_recommend' => 'boolean',
            'is_new' => 'boolean',
            'sort' => 'integer',
            'status' => 'boolean',
        ],
        'product-specs' => [
            'product_id' => 'required|integer',
            'name' => 'required|string|max:50',
            'sort' => 'integer',
        ],
        'product-spec-values' => [
            'spec_id' => 'required|integer',
            'value' => 'required|string|max:100',
            'image' => 'nullable|string|max:255',
            'sort' => 'integer',
        ],
        'product-skus' => [
            'product_id' => 'required|integer',
            'sku_code' => 'required|string|max:64',
            'spec_values' => 'nullable|array',
            'spec_text' => 'nullable|string|max:255',
            'price' => 'numeric|min:0',
            'market_price' => 'numeric|min:0',
            'stock' => 'integer|min:0',
            'locked_stock' => 'integer|min:0',
            'weight' => 'numeric|min:0',
            'image' => 'nullable|string|max:255',
            'barcode' => 'nullable|string|max:64',
            'status' => 'boolean',
        ],
    ];

    /** @var array<string, string> */
    protected array $labels = [
        'product-categories' => '商品分类',
        'products' => '商品',
        'product-specs' => '商品规格组',
        'product-spec-values' => '商品规格值',
        'product-skus' => '商品SKU',
    ];
}
