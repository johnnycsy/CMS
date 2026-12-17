<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_cart', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('cms_user')->cascadeOnDelete()->cascadeOnUpdate()->comment('核心用户ID');
            $table->foreignId('product_id')->constrained('cms_product')->cascadeOnDelete()->cascadeOnUpdate()->comment('商品ID');
            $table->foreignId('sku_id')->constrained('cms_product_sku')->cascadeOnDelete()->cascadeOnUpdate()->comment('SKU ID');
            $table->unsignedInteger('quantity')->default(1)->comment('购买数量');
            $table->boolean('is_selected')->default(true)->comment('是否勾选结算');
            $table->timestamps();
            $table->unique(['user_id', 'sku_id'], 'cart_uk_user_sku');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_cart');
    }
};
