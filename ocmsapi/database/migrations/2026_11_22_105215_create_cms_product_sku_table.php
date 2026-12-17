<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_product_sku', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('cms_product')->cascadeOnDelete()->cascadeOnUpdate()->comment('所属商品ID');
            $table->string('sku_code', 64)->unique('product_sku_uk_sku_code')->comment('SKU编码');
            $table->json('spec_values')->nullable()->comment('规格值组合 JSON');
            $table->string('spec_text', 255)->nullable()->comment('规格文本摘要');
            $table->decimal('price', 10, 2)->default(0)->comment('SKU销售价');
            $table->decimal('market_price', 10, 2)->default(0)->comment('SKU市场价');
            $table->unsignedInteger('stock')->default(0)->index('product_sku_idx_stock')->comment('可用库存');
            $table->unsignedInteger('locked_stock')->default(0)->comment('锁定库存');
            $table->decimal('weight', 10, 3)->default(0)->comment('SKU重量（kg）');
            $table->string('image', 255)->nullable()->comment('SKU图片URL');
            $table->string('barcode', 64)->nullable()->comment('条形码');
            $table->boolean('status')->default(true)->comment('状态：1启用 0禁用');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_product_sku');
    }
};
