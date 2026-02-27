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
        Schema::table('wipwholestatus_changes', function (Blueprint $table) {
            // 先刪掉舊的索引
            $table->dropIndex(['applicant_id']);
            $table->dropIndex(['approver_id']);

            // 變更欄位型態（string → unsignedBigInteger）
            $table->unsignedBigInteger('applicant_id')->comment('申請人')->change();
            $table->unsignedBigInteger('approver_id')->nullable()->comment('審核人')->change();

            // 設定外鍵關聯 users.id
            $table->foreign('applicant_id')->references('id')->on('users');
            $table->foreign('approver_id')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wipwholestatus_changes', function (Blueprint $table) {
            // 先移除外鍵
            $table->dropForeign(['applicant_id']);
            $table->dropForeign(['approver_id']);

            // 變回原來 string
            $table->string('applicant_id', 20)->comment('申請人')->change();
            $table->string('approver_id', 20)->nullable()->comment('審核人')->change();

            // 補回 index
            $table->index('applicant_id');
            $table->index('approver_id');
        });
    }
};
