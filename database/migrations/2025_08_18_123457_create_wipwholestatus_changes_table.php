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
        Schema::create('wipwholestatus_changes', function (Blueprint $table) {
            $table->id();
            $table->integer('wip_id')->comment('大日程ID')->index();
            $table->string('field_name', 50)->comment('欄位名稱');
            $table->string('old_value', 50)->nullable()->comment('舊值');
            $table->string('new_value', 50)->nullable()->comment('新值');
            $table->string('reason', 50)->nullable()->comment('變更原因');
            $table->string('applicant_id', 20)->comment('申請人')->index();
            $table->timestamp('applied_at')->useCurrent()->comment('申請時間');
            $table->string('approver_id', 20)->nullable()->comment('審核人')->index();
            $table->timestamp('approved_at')->nullable()->comment('審核時間');
            $table->tinyInteger('status')->default(0)->comment('狀態：0審核中 1通過 2駁回');
        });
        DB::statement("ALTER TABLE wipwholestatus_changes COMMENT = '大日程更改紀錄';");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wipwholestatus_changes');
    }
};
