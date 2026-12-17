<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cart extends Model
{
    protected $table = 'cms_cart';

    /** @var array<int, string> */
    protected $fillable = [
        'user_id',
        'product_id',
        'sku_id',
        'quantity',
        'is_selected',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'user_id' => 'integer',
        'product_id' => 'integer',
        'sku_id' => 'integer',
        'quantity' => 'integer',
        'is_selected' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(CmsUser::class, 'user_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function sku(): BelongsTo
    {
        return $this->belongsTo(ProductSku::class, 'sku_id');
    }
}
