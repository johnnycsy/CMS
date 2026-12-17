<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique('user_uk_user_id')->constrained('users')->cascadeOnDelete()->cascadeOnUpdate()->comment('认证账号ID');
            $table->string('username', 64)->comment('用户昵称');
            $table->string('real_name', 64)->nullable()->comment('真实姓名');
            $table->string('avatar', 255)->nullable()->comment('用户头像URL');
            $table->unsignedTinyInteger('gender')->default(0)->comment('性别：0未知 1男 2女');
            $table->date('birthday')->nullable()->comment('出生日期');
            $table->string('mobile', 20)->nullable()->unique('user_uk_mobile')->comment('手机号码');
            $table->string('email', 100)->nullable()->comment('电子邮箱');
            $table->unsignedTinyInteger('member_level')->default(1)->index('user_idx_member_level')->comment('会员等级');
            $table->unsignedInteger('points')->default(0)->comment('可用积分');
            $table->unsignedInteger('growth_value')->default(0)->comment('成长值');
            $table->decimal('balance', 10, 2)->default(0)->comment('账户余额');
            $table->unsignedInteger('order_count')->default(0)->comment('累计下单数');
            $table->decimal('total_amount', 12, 2)->default(0)->comment('累计消费金额');
            $table->string('register_source', 30)->default('web')->comment('注册来源');
            $table->boolean('status')->default(true)->index('user_idx_status')->comment('状态：1正常 0禁用');
            $table->boolean('is_verified')->default(false)->comment('是否完成手机/实名验证');
            $table->dateTime('last_login_at')->nullable()->comment('最后登录时间');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_user');
    }
};
