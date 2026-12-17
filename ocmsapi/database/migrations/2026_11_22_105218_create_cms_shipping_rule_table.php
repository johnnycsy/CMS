<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_shipping_rule', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->comment('规则名称');
            $table->unsignedTinyInteger('shipping_type')->default(1)->index('shipping_rule_idx_shipping_type')->comment('配送方式：1快递 2物流 3自提 4电子配送');
            $table->unsignedTinyInteger('billing_type')->default(1)->comment('计费方式：1按件数 2按重量 3按金额 4固定运费');
            $table->decimal('first_unit', 10, 3)->default(1)->comment('首件/首重/首额基数');
            $table->decimal('first_fee', 10, 2)->default(0)->comment('首件/首重运费');
            $table->decimal('next_unit', 10, 3)->default(1)->comment('续件/续重/续额基数');
            $table->decimal('next_fee', 10, 2)->default(0)->comment('续件/续重运费');
            $table->decimal('free_threshold', 10, 2)->default(0)->comment('满额包邮门槛');
            $table->json('regions')->nullable()->comment('适用区域列表，NULL表示全国');
            $table->unsignedInteger('sort')->default(0)->comment('优先级排序');
            $table->boolean('status')->default(true)->comment('状态：1启用 0禁用');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'sort'], 'shipping_rule_idx_status_sort');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_shipping_rule');
    }
};
