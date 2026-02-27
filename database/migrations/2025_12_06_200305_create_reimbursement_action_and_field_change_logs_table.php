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
        // 費用申請單(廠商)操作記錄
        Schema::create('reimbursement_vendor_action_logs', function (Blueprint $table) {
            $table->id()->comment('流水號');
            $table->string('bill_no', 50)->index()->comment('單據編號');
            $table->enum('action', [
                '送審',
                '退回',
                '核准',
                '作廢',
                '撤回',
                '改回審核中',
                '工事提交',
                '工事退回'
            ])->index()->comment('操作類型');
            $table->tinyInteger('prev_state')->comment('操作前狀態(0草稿,1審核中,2通過,3作廢,5退回)');
            $table->tinyInteger('new_state')->comment('操作後狀態(0草稿,1審核中,2通過,3作廢,5退回)');
            $table->string('note', 1500)->nullable()->comment('備註');
            $table->unsignedBigInteger('created_by')->nullable()->comment('建立者ID');
            $table->timestamp('created_at')->useCurrent()->index()->comment('操作時間');

            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->comment('費用申請單(廠商)操作記錄');
        });

        // 費用申請單(員工)操作記錄
        Schema::create('reimbursement_employee_action_logs', function (Blueprint $table) {
            $table->id()->comment('流水號');
            $table->unsignedBigInteger('rib_id')->index()->comment('員工費用申請單ID');
            $table->enum('action', [
                '送審',
                '退回',
                '核准',
                '作廢',
                '撤回',
                '改回審核中',
                '工事提交',
                '工事退回'
            ])->index()->comment('操作類型');
            $table->tinyInteger('prev_state')->comment('操作前狀態(0草稿,1審核中,2通過,3作廢,5退回)');
            $table->tinyInteger('new_state')->comment('操作後狀態');
            $table->string('note', 1500)->nullable()->comment('備註');
            $table->unsignedBigInteger('created_by')->nullable()->comment('建立者ID');
            $table->timestamp('created_at')->useCurrent()->index()->comment('操作時間');

            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->comment('費用申請單(員工)操作記錄');
        });

        // 費用申請單欄位變更記錄
        Schema::create('reimbursement_field_change_logs', function (Blueprint $table) {
            $table->id()->comment('流水號');
            $table->enum('type', ['vendor', 'employee'])->index()->comment('表單類型(vendor:廠商, employee:員工)');
            $table->string('key', 50)->index()->comment('關聯主鍵(廠商:BillNo, 員工:rib_id)');
            $table->integer('row_code')->index()->comment('0表示主表, 其他表示明細行號');
            $table->string('field', 50)->comment('欄位名稱');
            $table->text('old_value')->nullable()->comment('變更前值');
            $table->text('new_value')->nullable()->comment('變更後值');
            $table->unsignedBigInteger('created_by')->nullable()->comment('建立者ID');
            $table->timestamp('created_at')->useCurrent()->index()->comment('變更時間');

            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->index(['type', 'key', 'row_code']);
            $table->comment('費用申請單欄位變更記錄');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reimbursement_field_change_logs');
        Schema::dropIfExists('reimbursement_employee_action_logs');
        Schema::dropIfExists('reimbursement_vendor_action_logs');
    }
};
