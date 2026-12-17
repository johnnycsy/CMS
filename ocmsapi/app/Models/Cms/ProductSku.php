<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductSku extends Model
{
    use SoftDeletes;

    protected $table = 'cms_product_sku';

    /** @var array<int, string> */
    protected $fillable = [
        'product_id',
        'sku_code',
        'spec_values',
        'spec_text',
        'price',
        'market_price',
        'stock',
        'locked_stock',
        'weight',
        'image',
        'barcode',
        'status',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'product_id' => 'integer',
        'spec_values' => 'array',
        'price' => 'decimal:2',
        'market_price' => 'decimal:2',
        'stock' => 'integer',
        'locked_stock' => 'integer',
        'weight' => 'decimal:3',
        'status' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
