<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductSpec extends Model
{
    protected $table = 'cms_product_spec';

    /** @var array<int, string> */
    protected $fillable = [
        'product_id',
        'name',
        'sort',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'product_id' => 'integer',
        'sort' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function values(): HasMany
    {
        return $this->hasMany(ProductSpecValue::class, 'spec_id');
    }
}
