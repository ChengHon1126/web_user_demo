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
        Schema::create('page', function (Blueprint $table) {
            $table->id();
            $table->integer('page_id')->comment('頁面ID');
            $table->string('title_zh', 10)->comment('中文名稱');
            $table->string('title_en', 10)->comment('英文名稱');
            $table->integer('seq')->default(1)->comment('排序');
            $table->boolean('is_visible')->default(true)->comment('是否顯示');
            $table->boolean('is_menu')->default(false)->comment('是否為menu');
            $table->string('path', 255)->comment('路徑');
            $table->timestamps();
            $table->string('created_by',20)->comment('建立人');
            $table->string('updated_by',20)->comment('最後更新人');
            $table->timestamp('deleted_at')->nullable()->comment('刪除時間');
            $table->string('deleted_by',20)->nullable()->comment('刪除人');

            // 加入索引提升查詢效能
            $table->index('title_zh');
            $table->index('title_en');
            $table->index('seq');
            $table->index('is_visible');
            $table->index('is_menu');
            $table->index('path');
            $table->index('created_by');
            $table->index('updated_by');
            $table->index('deleted_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('page');
    }
};
