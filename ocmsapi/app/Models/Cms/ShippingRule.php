<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShippingRule extends Model
{
    use SoftDeletes;

    protected $table = 'cms_shipping_rule';

    /** @var array<int, string> */
    protected $fillable = [
        'name',
        'shipping_type',
        'billing_type',
        'first_unit',
        'first_fee',
        'next_unit',
        'next_fee',
        'free_threshold',
        'regions',
        'sort',
        'status',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'shipping_type' => 'integer',
        'billing_type' => 'integer',
        'first_unit' => 'decimal:3',
        'first_fee' => 'decimal:2',
        'next_unit' => 'decimal:3',
        'next_fee' => 'decimal:2',
        'free_threshold' => 'decimal:2',
        'regions' => 'array',
        'sort' => 'integer',
        'status' => 'boolean',
    ];
}
