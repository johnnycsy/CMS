<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_product_category', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('cms_product_category')->restrictOnDelete()->cascadeOnUpdate()->comment('父级分类ID，NULL表示顶级分类');
            $table->string('path', 500)->default('/')->index('product_category_idx_path')->comment('层级路径（物化路径）');
            $table->unsignedTinyInteger('level')->default(1)->comment('分类层级，从1开始');
            $table->string('name', 100)->comment('商品分类名称');
            $table->string('alias', 100)->nullable()->comment('英文别名/标识');
            $table->string('cover_image', 255)->nullable()->comment('分类封面图URL');
            $table->string('description', 500)->nullable()->comment('分类简介');
            $table->unsignedInteger('sort')->default(0)->index('product_category_idx_sort')->comment('同级排序值');
            $table->boolean('is_show')->default(true)->comment('是否前台显示');
            $table->boolean('status')->default(true)->comment('状态：1启用 0禁用');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_product_category');
    }
};
