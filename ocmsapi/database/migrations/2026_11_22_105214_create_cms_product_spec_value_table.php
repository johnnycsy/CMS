<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_product_spec_value', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spec_id')->constrained('cms_product_spec')->cascadeOnDelete()->cascadeOnUpdate()->comment('所属规格组ID');
            $table->string('value', 100)->comment('规格值名称');
            $table->string('image', 255)->nullable()->comment('规格值图片URL');
            $table->unsignedInteger('sort')->default(0)->comment('排序值');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_product_spec_value');
    }
};
