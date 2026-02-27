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
        Schema::create('characters', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255)->comment('角色名稱');
            $table->timestamp('created_at')->comment('建立時間');
            $table->string('created_by', 20)->comment('建立人');
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate()->comment('最後更新時間');
            $table->string('updated_by', 20)->comment('最後更新人');
            $table->timestamp('deleted_at')->nullable()->comment('刪除時間');
            $table->string('deleted_by', 20)->nullable()->comment('刪除人');

            // 加入索引提升查詢效能
            $table->index('name');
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
        Schema::dropIfExists('characters');
    }
};
