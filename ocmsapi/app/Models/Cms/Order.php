<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes;

    protected $table = 'cms_order';

    /** @var array<int, string> */
    protected $fillable = [
        'order_no',
        'user_id',
        'shipping_rule_id',
        'goods_amount',
        'discount_amount',
        'shipping_fee',
        'payable_amount',
        'paid_amount',
        'pay_method',
        'pay_status',
        'order_status',
        'receiver_name',
        'receiver_phone',
        'receiver_province',
        'receiver_city',
        'receiver_district',
        'receiver_address',
        'shipping_no',
        'remark',
        'paid_at',
        'shipped_at',
        'completed_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'user_id' => 'integer',
        'shipping_rule_id' => 'integer',
        'goods_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'shipping_fee' => 'decimal:2',
        'payable_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'pay_status' => 'integer',
        'order_status' => 'integer',
        'paid_at' => 'datetime',
        'shipped_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(CmsUser::class, 'user_id');
    }

    public function shippingRule(): BelongsTo
    {
        return $this->belongsTo(ShippingRule::class, 'shipping_rule_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }
}
