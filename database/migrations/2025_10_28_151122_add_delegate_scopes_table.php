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
        Schema::create('delegate_scopes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('delegate_id')->comment('代理記錄ID');
            $table->enum('scope_type', ['all', 'menu_sub', 'permission', 'department'])
                ->comment('範圍類型：all=全範圍, menu_sub=選單, permission=特定權限, department=特定部門主管');
            $table->unsignedBigInteger('menu_sub_id')->nullable()->comment('子選單ID（當scope_type=menu_sub時使用）');
            $table->string('permission_name')->nullable()->comment('權限名稱（當scope_type=permission時使用）');
            $table->string('department_id')->nullable()->comment('部門ID（當scope_type=department時使用）');
            $table->text('description')->nullable()->comment('範圍說明');
            $table->unsignedBigInteger('created_by')->nullable()->comment('建立者ID');
            $table->unsignedBigInteger('updated_by')->nullable()->comment('更新者ID');
            $table->timestamps();

            // 外鍵約束
            $table->foreign('delegate_id')->references('id')->on('delegates')->onDelete('cascade');
            $table->foreign('menu_sub_id')->references('id')->on('menu_sub')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('department_id')->references('dept_id')->on('t8_department')->nullOnDelete();

            // 索引
            $table->index(['delegate_id', 'scope_type']);
            $table->index(['menu_sub_id']);
            $table->index(['created_by']);
            $table->index(['updated_by']);
            $table->index(['department_id']);

            $table->comment('代理範圍設定');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delegate_scopes');
    }
};
