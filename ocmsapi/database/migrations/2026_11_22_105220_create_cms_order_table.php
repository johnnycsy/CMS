<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_order', function (Blueprint $table) {
            $table->id();
            $table->string('order_no', 64)->unique('order_uk_order_no')->comment('订单号');
            $table->foreignId('user_id')->constrained('cms_user')->restrictOnDelete()->cascadeOnUpdate()->comment('下单核心用户ID');
            $table->foreignId('shipping_rule_id')->nullable()->constrained('cms_shipping_rule')->nullOnDelete()->cascadeOnUpdate()->comment('选用的配送规则ID');
            $table->decimal('goods_amount', 10, 2)->default(0)->comment('商品总金额');
            $table->decimal('discount_amount', 10, 2)->default(0)->comment('优惠金额');
            $table->decimal('shipping_fee', 10, 2)->default(0)->comment('运费');
            $table->decimal('payable_amount', 10, 2)->default(0)->comment('应付金额');
            $table->decimal('paid_amount', 10, 2)->default(0)->comment('实付金额');
            $table->string('pay_method', 30)->nullable()->comment('支付方式');
            $table->unsignedTinyInteger('pay_status')->default(0)->comment('支付状态：0未支付 1已支付 2已退款');
            $table->unsignedTinyInteger('order_status')->default(0)->index('order_idx_order_status')->comment('订单状态：0待付款 1待发货 2待收货 3已完成 4已取消 5售后中');
            $table->string('receiver_name', 50)->comment('收货人姓名');
            $table->string('receiver_phone', 30)->comment('收货人手机号');
            $table->string('receiver_province', 50)->nullable()->comment('收货省份');
            $table->string('receiver_city', 50)->nullable()->comment('收货城市');
            $table->string('receiver_district', 50)->nullable()->comment('收货区县');
            $table->string('receiver_address', 255)->comment('详细收货地址');
            $table->string('shipping_no', 64)->nullable()->comment('物流单号');
            $table->string('remark', 500)->nullable()->comment('订单备注');
            $table->dateTime('paid_at')->nullable()->comment('支付时间');
            $table->dateTime('shipped_at')->nullable()->comment('发货时间');
            $table->dateTime('completed_at')->nullable()->comment('完成时间');
            $table->timestamps();
            $table->softDeletes();
            $table->index('created_at', 'order_idx_created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_order');
    }
};
