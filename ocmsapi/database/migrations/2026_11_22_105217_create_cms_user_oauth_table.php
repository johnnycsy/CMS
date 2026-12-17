<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_user_oauth', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('cms_user')->cascadeOnDelete()->cascadeOnUpdate()->comment('关联的核心用户ID');
            $table->string('provider', 30)->comment('第三方平台');
            $table->string('openid', 128)->comment('第三方平台用户唯一标识');
            $table->string('unionid', 128)->nullable()->index('user_oauth_idx_unionid')->comment('开放平台统一标识');
            $table->string('nickname', 100)->nullable()->comment('第三方账号昵称');
            $table->string('avatar', 255)->nullable()->comment('第三方账号头像URL');
            $table->string('access_token', 255)->nullable()->comment('第三方访问令牌');
            $table->string('refresh_token', 255)->nullable()->comment('第三方刷新令牌');
            $table->dateTime('token_expires_at')->nullable()->comment('访问令牌过期时间');
            $table->string('scope', 255)->nullable()->comment('第三方授权权限范围');
            $table->boolean('status')->default(true)->comment('绑定状态：1有效 0已解绑');
            $table->timestamps();
            $table->unique(['provider', 'openid'], 'user_oauth_uk_provider_openid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_user_oauth');
    }
};
