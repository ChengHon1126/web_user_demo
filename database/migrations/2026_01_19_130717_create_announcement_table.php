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
        Schema::create('announcement_types', function (Blueprint $table) {
            $table->id();
            $table->string('type_name', 100)->comment('公告類型名稱');
            $table->string('color', 30)->nullable()->comment('顯示顏色');
            $table->unsignedInteger('sort_order')->default(0)->comment('排序');
            $table->boolean('is_active')->default(true)->comment('是否啟用');
        });
        DB::statement("ALTER TABLE announcement_types COMMENT = '公告類型';");
        DB::table('announcement_types')->insertOrIgnore([
            ['id' => 1, 'type_name' => '系統更新', 'color' => 'primary', 'sort_order' => 1],
            ['id' => 2, 'type_name' => '硬體升級', 'color' => 'info', 'sort_order' => 2],
            ['id' => 3, 'type_name' => '盤點作業', 'color' => 'warning', 'sort_order' => 3],
            ['id' => 4, 'type_name' => '規章辦法', 'color' => 'secondary', 'sort_order' => 4],
            ['id' => 5, 'type_name' => '會議記錄', 'color' => 'accent', 'sort_order' => 5],
            ['id' => 6, 'type_name' => '獎勵公告', 'color' => 'success', 'sort_order' => 6],
            ['id' => 7, 'type_name' => '懲處公告', 'color' => 'error', 'sort_order' => 7],
            ['id' => 8, 'type_name' => '人事公告', 'color' => 'info', 'sort_order' => 8],
            ['id' => 9, 'type_name' => '緊急公告', 'color' => 'error', 'sort_order' => 9],
            ['id' => 10, 'type_name' => '組織異動', 'color' => 'warning', 'sort_order' => 10],
            ['id' => 11, 'type_name' => '其他', 'color' => 'neutral', 'sort_order' => 11],
        ]);

        Schema::create('announcement', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200)->comment('主旨');
            $table->text('content')->nullable()->comment('內容');
            $table->unsignedBigInteger('type_id')->comment('類別')->index();
            $table->unsignedTinyInteger('status')->default(0)->comment('狀態(0草稿1發布2下架)')->index();
            $table->boolean('is_pinned')->default(false)->comment('是否置頂')->index();
            //$table->boolean('is_published')->default(false)->comment('是否發布');
            $table->boolean('is_forced_read')->default(false)->comment('是否強制閱讀');
            $table->timestamp('start_at')->nullable()->comment('開始時間');
            $table->timestamp('end_at')->nullable()->comment('結束時間');
            $table->foreignId('created_by')->constrained('users')->comment('建立人');
            $table->timestamp('created_at')->useCurrent()->comment('建立時間');
            $table->foreignId('updated_by')->nullable()->constrained('users')->comment('更新人');
            $table->timestamp('updated_at')->nullable()->useCurrentOnUpdate()->comment('更新時間');
            $table->foreignId('deleted_by')->nullable()->constrained('users')->comment('刪除人');
            //$table->timestamps();
            $table->softDeletes();
            $table->foreign('type_id')->references('id')->on('announcement_types');
        });
        DB::statement("ALTER TABLE announcement COMMENT = '公告';");


        Schema::create('announcement_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained('announcement')->onDelete('cascade')->comment('公告ID');
            $table->enum('target_type', ['all', 'role', 'department', 'user'])->comment('目標類型');
            $table->boolean('is_excluded')->default(false)->comment('是否排除');
            $table->string('target_id', 20)->nullable()->comment('目標ID (role_id, department_id, user_id)');
        });
        DB::statement("ALTER TABLE announcement_targets COMMENT = '公告目標對象';");

        Schema::create('announcement_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained('announcement')->onDelete('cascade')->comment('公告ID');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade')->comment('使用者ID');
            $table->timestamp('read_at')->useCurrent()->comment('閱讀時間');
            $table->timestamp('acknowledged_at')->nullable()->comment('點擊「我已閱讀」時間');
            $table->ipAddress('ip_address')->nullable()->comment('IP位址');

            // 複合唯一索引,確保同一使用者對同一公告只記錄一次
            $table->unique(['announcement_id', 'user_id']);

            // 索引優化查詢
            $table->index('announcement_id');
            $table->index('user_id');
        });
        DB::statement("ALTER TABLE announcement_reads COMMENT = '公告閱讀記錄';");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('announcement_reads');
        Schema::dropIfExists('announcement_targets');
        Schema::dropIfExists('announcement');
        Schema::dropIfExists('announcement_types');
    }
};
