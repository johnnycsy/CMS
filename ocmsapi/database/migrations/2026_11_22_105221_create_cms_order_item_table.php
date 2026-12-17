<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_order_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('cms_order')->cascadeOnDelete()->cascadeOnUpdate()->comment('所属订单ID');
            $table->foreignId('product_id')->constrained('cms_product')->restrictOnDelete()->cascadeOnUpdate()->comment('商品ID');
            $table->foreignId('sku_id')->constrained('cms_product_sku')->restrictOnDelete()->cascadeOnUpdate()->comment('SKU ID');
            $table->string('product_name', 200)->comment('商品名称快照');
            $table->string('spec_text', 255)->nullable()->comment('规格文本快照');
            $table->string('product_image', 255)->nullable()->comment('商品图片快照URL');
            $table->decimal('price', 10, 2)->comment('成交单价快照');
            $table->unsignedInteger('quantity')->comment('购买数量');
            $table->decimal('total_amount', 10, 2)->comment('小计金额');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_order_item');
    }
};
