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
        Schema::create('os_navigation_class', function (Blueprint $table) {
            $table->increments('id');
            $table->dateTime('create_time')->nullable()->comment('创建时间');
            $table->dateTime('update_time')->nullable()->comment('更新时间');
            $table->integer('guid')->nullable()->comment('GUID');
            $table->string('oc_notes')->nullable()->comment('系统备注');
            $table->string('oc_des')->nullable()->comment('系统描述');
            $table->string('oc_taps')->nullable()->comment('系统标签');
            $table->string('nav_class_name')->nullable()->comment('导航分类名称');
            $table->integer('nav_affiliated_id')->default(0)->comment('所属顶级ID，顶级默认：0');
            $table->integer('nav_superior_id')->default(0)->comment('所属上级ID，顶级默认：0');
            $table->integer('nav_order_nums')->default(0)->comment('显示顺序：正式-值越小越靠前');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('os_navigation_class');
    }
};
