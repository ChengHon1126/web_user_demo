<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {        
        // 主表
        Schema::create('work_leader_daily_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('identity_type')->nullable()->comment('身份類型'); //1工勘人員, 2工事組長
            $table->date('apply_date')->comment('申報日期');            
            $table->char('area_no', 1)->comment('分區')->index();
            $table->foreignId('created_by')->constrained('users')->comment('填寫人');
            $table->timestamp('created_at')->comment('填寫時間');
            $table->string('dept_id', 10)->comment('部門')->nullable();
            $table->unsignedTinyInteger('approval_status')->default(0)->comment('流程狀態');
            $table->unsignedBigInteger('approval_requests_id')->nullable()->comment('申請流程ID');
            $table->string('fd_id', 20)->nullable()->comment('舊id');
            $table->softDeletes();            
            $table->foreign('area_no')->references('area_no')->on('area');
            $table->foreign('approval_status')->references('id')->on('approval_status');
            $table->foreign('approval_requests_id')->references('id')->on('approval_requests');
        });
        DB::statement("ALTER TABLE work_leader_daily_log COMMENT = '工勘 / 工事組長日報表';");

        // 明細表
        Schema::create('work_leader_daily_log_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->constrained('work_leader_daily_log', 'id')->comment('主表ID');
            $table->unsignedBigInteger('wip_id')->comment('大日程ID')->index();
            $table->string('facility_no', 15)->comment('作番號');
            $table->string('custom', 30)->comment('客戶名稱');
            $table->string('work_no', 3)->comment('作業內容代碼');
            $table->string('site_status', 3)->nullable()->comment('工勘狀態');
            $table->unsignedTinyInteger('elevator_status')->nullable()->comment('電梯狀態');
            $table->unsignedInteger('hours')->nullable()->comment('申報時數');
            $table->string('remark')->nullable()->comment('備註');
        });
        DB::statement("ALTER TABLE work_leader_daily_log_details COMMENT = '工勘 / 工事組長日報表明細';");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('work_leader_daily_log_details');
        Schema::dropIfExists('work_leader_daily_log');
    }
};