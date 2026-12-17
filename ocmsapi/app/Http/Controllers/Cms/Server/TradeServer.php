<?php

namespace App\Http\Controllers\Cms\Server;

use App\Models\Cms\Cart;
use App\Models\Cms\Order;
use App\Models\Cms\OrderItem;
use App\Models\Cms\ShippingRule;
use Illuminate\Database\Eloquent\Model;

/**
 * 交易模块业务服务。
 *
 * 管理运费配送规则、购物车、订单与订单明细的数据读写。
 */
class TradeServer extends CrudServer
{
    /** @var array<string, class-string<Model>> */
    protected array $resources = [
        'shipping-rules' => ShippingRule::class,
        'carts' => Cart::class,
        'orders' => Order::class,
        'order-items' => OrderItem::class,
    ];

    /** @var array<string, array<string, string>> */
    protected array $rules = [
        'shipping-rules' => [
            'name' => 'required|string|max:100',
            'shipping_type' => 'integer|min:1|max:4',
            'billing_type' => 'integer|min:1|max:4',
            'first_unit' => 'numeric|min:0',
            'first_fee' => 'numeric|min:0',
            'next_unit' => 'numeric|min:0',
            'next_fee' => 'numeric|min:0',
            'free_threshold' => 'numeric|min:0',
            'regions' => 'nullable|array',
            'sort' => 'integer',
            'status' => 'boolean',
        ],
        'carts' => [
            'user_id' => 'required|integer',
            'product_id' => 'required|integer',
            'sku_id' => 'required|integer',
            'quantity' => 'integer|min:1',
            'is_selected' => 'boolean',
        ],
        'orders' => [
            'order_no' => 'required|string|max:64',
            'user_id' => 'required|integer',
            'shipping_rule_id' => 'nullable|integer',
            'goods_amount' => 'numeric|min:0',
            'discount_amount' => 'numeric|min:0',
            'shipping_fee' => 'numeric|min:0',
            'payable_amount' => 'numeric|min:0',
            'paid_amount' => 'numeric|min:0',
            'pay_method' => 'nullable|string|max:30',
            'pay_status' => 'integer|min:0|max:2',
            'order_status' => 'integer|min:0|max:5',
            'receiver_name' => 'required|string|max:50',
            'receiver_phone' => 'required|string|max:30',
            'receiver_province' => 'nullable|string|max:50',
            'receiver_city' => 'nullable|string|max:50',
            'receiver_district' => 'nullable|string|max:50',
            'receiver_address' => 'required|string|max:255',
            'shipping_no' => 'nullable|string|max:64',
            'remark' => 'nullable|string|max:500',
            'paid_at' => 'nullable|date',
            'shipped_at' => 'nullable|date',
            'completed_at' => 'nullable|date',
        ],
        'order-items' => [
            'order_id' => 'required|integer',
            'product_id' => 'required|integer',
            'sku_id' => 'required|integer',
            'product_name' => 'required|string|max:200',
            'spec_text' => 'nullable|string|max:255',
            'product_image' => 'nullable|string|max:255',
            'price' => 'numeric|min:0',
            'quantity' => 'integer|min:1',
            'total_amount' => 'numeric|min:0',
        ],
    ];

    /** @var array<string, string> */
    protected array $labels = [
        'shipping-rules' => '运费规则',
        'carts' => '购物车',
        'orders' => '订单',
        'order-items' => '订单明细',
    ];
}
