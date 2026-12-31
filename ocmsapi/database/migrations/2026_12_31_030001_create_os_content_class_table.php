<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('os_content_class', function (Blueprint $table) {
            $table->increments('id');
            $table->dateTime('create_time')->nullable()->comment('创建时间');
            $table->dateTime('update_time')->nullable()->comment('更新时间');
            $table->integer('guid')->nullable()->comment('GUID');
            $table->string('oc_notes')->nullable()->comment('系统备注');
            $table->string('oc_des')->nullable()->comment('系统描述');
            $table->string('oc_taps')->nullable()->comment('系统标签');
            $table->string('co_class_name')->nullable()->comment('分类名称');
            $table->string('co_class_order')->nullable()->comment('显示顺序：正序，从小到大显示');
            $table->integer('co_affiliated_id')->nullable()->comment('所属顶级分类ID');
            $table->integer('co_superior_id')->nullable()->comment('所属上级分类ID');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('os_content_class');
    }
};
