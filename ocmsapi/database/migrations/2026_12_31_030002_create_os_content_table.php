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
        Schema::create('os_content', function (Blueprint $table) {
            $table->increments('id');
            $table->dateTime('create_time')->nullable()->comment('创建时间');
            $table->dateTime('update_time')->nullable()->comment('更新时间');
            $table->integer('guid')->nullable()->comment('GUID');
            $table->string('oc_notes')->nullable()->comment('系统备注');
            $table->string('oc_des')->nullable()->comment('系统描述');
            $table->string('oc_taps')->nullable()->comment('系统标签');
            $table->string('oc_title')->nullable()->comment('文章标题');
            $table->string('oc_subtitle')->nullable()->comment('副标题');
            $table->string('oc_summary')->nullable()->comment('文章摘要');
            $table->text('oc_content')->nullable()->comment('文章内容');
            $table->string('oc_cover_image')->nullable()->comment('封面图片');
            $table->integer('oc_class_id')->nullable()->comment('所属分类');
            $table->string('oc_article_type')->nullable()->comment('文章分类：普通文章、公告、新闻等');
            $table->string('oc_source')->nullable()->comment('文章来源：原创、转载等来源说明');
            $table->string('oc_source_url')->nullable()->comment('来源地址：url');
            $table->integer('oc_userId')->nullable()->comment('作者ID');
            $table->string('oc_published_at')->nullable()->comment('正式发布时间：部分情况下根据发布时间后才能查看');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('os_content');
    }
};
