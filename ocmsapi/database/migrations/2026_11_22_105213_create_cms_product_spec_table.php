<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_product_spec', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('cms_product')->cascadeOnDelete()->cascadeOnUpdate()->comment('所属商品ID');
            $table->string('name', 50)->comment('规格组名称，如 颜色、尺码');
            $table->unsignedInteger('sort')->default(0)->comment('排序值');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_product_spec');
    }
};
