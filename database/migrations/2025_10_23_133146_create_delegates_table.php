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
        Schema::create('delegates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('original_user_id')->nullable()->comment('原職務人員ID');
            $table->unsignedBigInteger('delegate_user_id')->nullable()->comment('代理人員ID');
            $table->date('start_date')->comment('代理開始日期');
            $table->date('end_date')->nullable()->comment('代理結束日期');
            $table->text('reason')->nullable()->comment('代理原因');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            // 外鍵約束
            $table->foreign('original_user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('delegate_user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();

            $table->comment('職位代理');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delegates');
    }
};
