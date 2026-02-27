<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 主表：手機遺失補辦
        Schema::create('phone_loss_replacements', function (Blueprint $table) {
            $table->id();

            // 建立者（users.id）
            $table->foreignId('creator_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            // 申報日期
            $table->date('apply_date');

            // 賠償方式（單選）：payroll_deduction | pay_finance
            $table->string('method', 50);
            // 說明、金額
            $table->text('note')->nullable();
            $table->unsignedInteger('amount')->nullable(); // 後端請將空字串轉為 null

            $table->foreignId('approval_requests_id')->nullable()->constrained('approval_requests')->comment('申請流程ID');
            $table->unsignedTinyInteger('approval_status')->default(0)->comment('流程狀態');
            $table->foreign('approval_status')->references('id')->on('approval_status');

            // 索引
            $table->index('apply_date');
            $table->index('creator_id');

            $table->timestamps();
            $table->softDeletes();
        });

        // 明細表：補發說明（多選）
        Schema::create('phone_loss_replacement_reasons', function (Blueprint $table) {
            $table->id();

            $table->foreignId('replacement_id')
                ->constrained('phone_loss_replacements')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            // 代碼：lost, screen_broken, no_call, no_boot, other
            $table->string('code', 50);

            // 中文標籤快照（避免前端文案變更影響歷史資料）
            $table->string('label', 100);

            $table->timestamps();

            $table->unique(['replacement_id', 'code']); // 同一筆只存一次同代碼
            $table->index('code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phone_loss_replacement_reasons');
        Schema::dropIfExists('phone_loss_replacements');
    }
};
