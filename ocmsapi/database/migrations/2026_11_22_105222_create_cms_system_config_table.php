<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_system_config', function (Blueprint $table) {
            $table->id();
            $table->string('config_group', 50)->default('base')->index('system_config_idx_config_group')->comment('配置分组');
            $table->string('config_key', 100)->comment('配置键');
            $table->text('config_value')->nullable()->comment('配置值');
            $table->string('config_type', 20)->default('string')->comment('值类型');
            $table->string('description', 255)->nullable()->comment('配置说明');
            $table->boolean('is_system')->default(false)->comment('是否系统内置');
            $table->unsignedInteger('sort')->default(0)->comment('排序值');
            $table->timestamps();
            $table->unique(['config_group', 'config_key'], 'system_config_uk_group_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_system_config');
    }
};
