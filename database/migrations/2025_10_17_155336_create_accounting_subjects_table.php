<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_subjects', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique()->comment('科目代碼');
            $table->string('name')->comment('科目名稱');
            $table->UnsignedBigInteger('created_by')->nullable()->comment('建立者');
            $table->UnsignedBigInteger('updated_by')->nullable()->comment('最後更新者');
            $table->timestamps();  // created_at, updated_at
            $table->softDeletes();
            // 外鍵
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
            // 整張表註解（MySQL限定）
            $table->comment('會計科目');
        });

        Schema::table('department_budgets', function (Blueprint $table) {
            $table->foreign('accounting_subject_id')->references('id')->on('accounting_subjects')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_subjects');
    }
};
