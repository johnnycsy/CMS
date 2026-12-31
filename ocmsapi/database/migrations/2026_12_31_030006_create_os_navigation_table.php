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
        Schema::create('os_navigation', function (Blueprint $table) {
            $table->increments('id');
            $table->dateTime('create_time')->nullable()->comment('创建时间');
            $table->dateTime('update_time')->nullable()->comment('更新时间');
            $table->integer('guid')->nullable()->comment('GUID');
            $table->string('oc_notes')->nullable()->comment('系统备注');
            $table->string('oc_des')->nullable()->comment('系统描述');
            $table->string('oc_taps')->nullable()->comment('系统标签');
            $table->string('nav_name')->nullable()->comment('导航名称');
            $table->string('nav_icon')->nullable()->comment('导航图标');
            $table->string('nav_code')->nullable()->comment('导航编码');
            $table->string('nav_url')->nullable()->comment('导航 URL 地址');
            $table->string('nav_target')->nullable()->comment('导航打开方式：对应前端模式');
            $table->integer('nav_order')->nullable()->comment('显示顺序：正序：从小到大显示');
            $table->integer('nav_visible')->nullable()->comment('是否显示');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('os_navigation');
    }
};
