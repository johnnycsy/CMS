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
        Schema::create('os_user', function (Blueprint $table) {
            $table->increments('id');
            $table->dateTime('create_time')->nullable()->comment('创建时间');
            $table->dateTime('update_time')->nullable()->comment('更新时间');
            $table->integer('guid')->nullable()->comment('GUID');
            $table->string('oc_notes')->nullable()->comment('系统备注');
            $table->string('oc_des')->nullable()->comment('系统描述');
            $table->string('oc_taps')->nullable()->comment('系统标签');
            $table->string('user_name')->nullable()->comment('用户名/帐号');
            $table->string('user_code')->nullable()->comment('用户编码');
            $table->string('nick_name')->nullable()->comment('呢称');
            $table->string('password')->nullable()->comment('密码：加密后的');
            $table->string('usr_sex')->nullable()->comment('性别');
            $table->dateTime('date_birth')->nullable()->comment('出生年月');
            $table->string('usr_des')->nullable()->comment('描述');
            $table->string('usr_taps')->nullable()->comment('用户标签');
            $table->string('usr_personality')->nullable()->comment('个性/标语');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('os_user');
    }
};
