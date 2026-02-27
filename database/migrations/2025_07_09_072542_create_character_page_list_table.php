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
        Schema::create('character_page_list', function (Blueprint $table) {
            $table->integer('character_id')->comment('character ID');
            $table->integer('page_list_id')->comment('page_list ID');

            // 設定複合主鍵
            $table->primary(['character_id', 'page_list_id']);

            // 加入索引提升查詢效能
            $table->index('character_id');
            $table->index('page_list_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('character_page_list');
    }
};
