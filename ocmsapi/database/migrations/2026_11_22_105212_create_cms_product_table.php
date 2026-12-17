<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('cms_product_category')->restrictOnDelete()->cascadeOnUpdate()->comment('所属商品分类ID');
            $table->string('product_no', 64)->unique('product_uk_product_no')->comment('商品货号/编码');
            $table->string('name', 200)->index('product_idx_name')->comment('商品名称');
            $table->string('sub_title', 300)->nullable()->comment('商品副标题/卖点');
            $table->string('cover_image', 255)->nullable()->comment('商品主图URL');
            $table->json('images')->nullable()->comment('商品轮播图URL数组');
            $table->longText('detail')->nullable()->comment('商品详情（富文本HTML）');
            $table->decimal('min_price', 10, 2)->default(0)->comment('SKU最低销售价');
            $table->decimal('max_price', 10, 2)->default(0)->comment('SKU最高销售价');
            $table->decimal('market_price', 10, 2)->default(0)->comment('市场价/划线价');
            $table->unsignedInteger('total_stock')->default(0)->comment('SKU总库存');
            $table->unsignedInteger('sales')->default(0)->comment('累计销量');
            $table->string('unit', 20)->default('件')->comment('计量单位');
            $table->decimal('weight', 10, 3)->default(0)->comment('商品默认重量（kg）');
            $table->boolean('is_recommend')->default(false)->comment('是否推荐');
            $table->boolean('is_new')->default(false)->comment('是否新品');
            $table->unsignedInteger('sort')->default(0)->comment('排序值');
            $table->boolean('status')->default(false)->comment('上架状态：1上架 0下架');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'sort'], 'product_idx_status_sort');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_product');
    }
};
