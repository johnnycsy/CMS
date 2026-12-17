<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_image_compress_config', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->comment('配置名称');
            $table->string('driver', 50)->default('local')->index('image_compress_config_idx_driver')->comment('压缩驱动：local/tinify/shortpixel');
            $table->string('api_key', 255)->nullable()->comment('第三方压缩服务API密钥');
            $table->string('api_secret', 255)->nullable()->comment('第三方压缩服务API密钥');
            $table->boolean('is_lossless')->default(true)->comment('是否无损压缩');
            $table->unsignedTinyInteger('compression_level')->default(6)->comment('压缩等级0-9');
            $table->unsignedInteger('max_width')->default(0)->comment('最大宽度（像素），0不限制');
            $table->unsignedInteger('max_height')->default(0)->comment('最大高度（像素），0不限制');
            $table->string('output_format', 20)->default('auto')->comment('输出格式：auto/jpg/png/webp');
            $table->boolean('convert_webp')->default(false)->comment('是否转换为WebP');
            $table->boolean('preserve_metadata')->default(false)->comment('是否保留EXIF等元数据');
            $table->boolean('status')->default(true)->index('image_compress_config_idx_status')->comment('状态：1启用 0禁用');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_image_compress_config');
    }
};
