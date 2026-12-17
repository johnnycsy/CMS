<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $table = 'cms_product';

    /** @var array<int, string> */
    protected $fillable = [
        'category_id',
        'product_no',
        'name',
        'sub_title',
        'cover_image',
        'images',
        'detail',
        'min_price',
        'max_price',
        'market_price',
        'total_stock',
        'sales',
        'unit',
        'weight',
        'is_recommend',
        'is_new',
        'sort',
        'status',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'category_id' => 'integer',
        'images' => 'array',
        'min_price' => 'decimal:2',
        'max_price' => 'decimal:2',
        'market_price' => 'decimal:2',
        'total_stock' => 'integer',
        'sales' => 'integer',
        'weight' => 'decimal:3',
        'is_recommend' => 'boolean',
        'is_new' => 'boolean',
        'sort' => 'integer',
        'status' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function skus(): HasMany
    {
        return $this->hasMany(ProductSku::class, 'product_id');
    }

    public function specs(): HasMany
    {
        return $this->hasMany(ProductSpec::class, 'product_id');
    }
}
