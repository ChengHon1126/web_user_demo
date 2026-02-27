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
        Schema::table('reimbursement_vendor_action_logs', function (Blueprint $table) {
            $table->enum('action', [
                '新增',
                '送審',
                '退回',
                '核准',
                '作廢',
                '撤回',
                '改回審核中',
                '工事提交',
                '工事退回'
            ])->comment('操作類型')->change();
        });

        Schema::table('reimbursement_employee_action_logs', function (Blueprint $table) {
            $table->enum('action', [
                '新增',
                '送審',
                '退回',
                '核准',
                '作廢',
                '撤回',
                '改回審核中',
                '工事提交',
                '工事退回'
            ])->comment('操作類型')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reimbursement_vendor_action_logs', function (Blueprint $table) {
            $table->enum('action', [
                '送審',
                '退回',
                '核准',
                '作廢',
                '撤回',
                '改回審核中',
                '工事提交',
                '工事退回'
            ])->index()->comment('操作類型')->change();
        });

        Schema::table('reimbursement_employee_action_logs', function (Blueprint $table) {
            $table->enum('action', [
                '送審',
                '退回',
                '核准',
                '作廢',
                '撤回',
                '改回審核中',
                '工事提交',
                '工事退回'
            ])->index()->comment('操作類型')->change();
        });
    }
};
