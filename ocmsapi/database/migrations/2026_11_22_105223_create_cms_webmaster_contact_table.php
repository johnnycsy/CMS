<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_webmaster_contact', function (Blueprint $table) {
            $table->id();
            $table->string('contact_type', 30)->index('webmaster_contact_idx_contact_type')->comment('联系方式类型');
            $table->string('contact_value', 255)->comment('联系方式内容');
            $table->string('label', 50)->nullable()->comment('显示名称');
            $table->string('qrcode', 255)->nullable()->comment('二维码图片URL');
            $table->unsignedInteger('sort')->default(0)->comment('排序值');
            $table->boolean('is_show')->default(true)->comment('是否前台展示');
            $table->boolean('status')->default(true)->comment('状态：1启用 0禁用');
            $table->timestamps();
            $table->index(['status', 'sort'], 'webmaster_contact_idx_status_sort');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_webmaster_contact');
    }
};
