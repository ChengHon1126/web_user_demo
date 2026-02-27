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
        Schema::create('quotation_material_tracking', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('quotation_id')->comment('報價單 ID');
            $table->timestamp('started_at')->comment('開始追蹤時間');
            $table->enum('status', ['tracking', 'notified', 'completed'])->default('tracking')->comment('追蹤狀態: tracking=追蹤中, notified=已通知, completed=已完成(進入T8)');
            $table->timestamp('notified_at')->nullable()->comment('通知時間');
            $table->text('notes')->nullable()->comment('備註');
            $table->timestamps();
            
            $table->index('quotation_id');
            $table->index('status');
            $table->index('started_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quotation_material_tracking');
    }
};
