<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_navigation_category', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('cms_navigation_category')->restrictOnDelete()->cascadeOnUpdate()->comment('父级分类ID，NULL表示顶级分类');
            $table->string('path', 500)->default('/')->index('navigation_category_idx_path')->comment('层级路径（物化路径），如 /1/2/5/');
            $table->unsignedTinyInteger('level')->default(1)->comment('分类层级，从1开始');
            $table->string('name', 100)->comment('导航分类名称');
            $table->string('alias', 100)->nullable()->comment('英文别名/标识');
            $table->string('icon', 255)->nullable()->comment('分类图标URL或图标类名');
            $table->string('link_url', 500)->nullable()->comment('跳转链接');
            $table->string('target', 10)->default('_self')->comment('链接打开方式：_self/_blank');
            $table->unsignedInteger('sort')->default(0)->comment('同级排序值，数值越小越靠前');
            $table->boolean('is_show')->default(true)->comment('是否前台显示');
            $table->boolean('status')->default(true)->comment('状态：1启用 0禁用');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['level', 'sort'], 'navigation_category_idx_level_sort');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_navigation_category');
    }
};
