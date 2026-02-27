<?php
// filepath: database/migrations/2025_10_08_XXXXXX_create_bonus_log_table.php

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
        Schema::create('bonus_changes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bonus_id')->comment('獎金ID');
            $table->string('contractno', 20)->nullable()->comment('合約號');
            $table->string('facilityno', 20)->nullable()->comment('合約號');
            $table->string('field_name', 50)->comment('欄位名稱');
            $table->string('old_value', 100)->nullable()->comment('舊值');
            $table->string('new_value', 100)->nullable()->comment('新值');
            $table->text('reason')->nullable()->comment('變更原因');

            // 申請人資訊
            $table->unsignedBigInteger('applicant_id')->comment('申請人');
            $table->timestamp('applied_at')->useCurrent()->comment('申請時間');

            // 初審資訊
            $table->boolean('first_status')->default(false)->nullable()->comment('初審狀態：0待審 1通過 2駁回');
            $table->unsignedBigInteger('first_approver_id')->nullable()->comment('初審人');
            $table->timestamp('first_approved_at')->nullable()->comment('初審時間');

            // 複審資訊
            $table->unsignedBigInteger('approver_id')->nullable()->comment('複審人');
            $table->timestamp('approved_at')->nullable()->comment('複審時間');

            // 狀態
            $table->tinyInteger('status')->default(0)->comment('狀態：0審核中 1通過 2駁回');
            $table->tinyInteger('change_type')->default(1)->comment('1=變更申請, 2=確認');

            $table->timestamps();

            // 索引
            $table->index('bonus_id');
            $table->index('contractno');
            $table->index('facilityno');
            $table->index('status');
            $table->index('applied_at');

            // 外鍵
            $table->foreign('applicant_id')->references('id')->on('users');
            $table->foreign('first_approver_id')->references('id')->on('users');
            $table->foreign('approver_id')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bonus_log');
    }
};
