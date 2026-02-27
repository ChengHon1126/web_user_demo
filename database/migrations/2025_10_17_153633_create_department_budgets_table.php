<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('department_budgets', function (Blueprint $table) {
            $table->id();
            $table->string('t8_department_id', 15)->nullable()->comment('部門 ID');
            $table->UnsignedBigInteger('accounting_subject_id')->nullable()->comment('會計科目 ID');
            $table->year('year')->comment('預算年度');
            for ($i = 1; $i <= 12; $i++) {
                $month = str_pad($i, 2, '0', STR_PAD_LEFT);
                $table->integer("m{$month}")->default(0)->comment("{$i}月預算金額（元）");
            }
            $table->text('remark')->nullable()->comment('備註說明');
            $table->UnsignedBigInteger('created_by')->nullable()->comment('建立者');
            $table->UnsignedBigInteger('updated_by')->nullable()->comment('最後更新者');
            $table->timestamps();  // created_at, updated_at
            $table->softDeletes();

            // 外鍵約束
            $table->foreign('t8_department_id')->references('dept_id')->on('t8_department')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
            // 唯一索引避免重複
            $table->unique(['t8_department_id', 'accounting_subject_id', 'year'], 'uniq_dept_acc_year');
            // 整張表註解（MySQL限定）
            $table->comment('部門年度預算表');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('department_budgets');
    }
};
