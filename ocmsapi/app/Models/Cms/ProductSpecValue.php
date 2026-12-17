<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductSpecValue extends Model
{
    protected $table = 'cms_product_spec_value';

    /** @var array<int, string> */
    protected $fillable = [
        'spec_id',
        'value',
        'image',
        'sort',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'spec_id' => 'integer',
        'sort' => 'integer',
    ];

    public function spec(): BelongsTo
    {
        return $this->belongsTo(ProductSpec::class, 'spec_id');
    }
}
