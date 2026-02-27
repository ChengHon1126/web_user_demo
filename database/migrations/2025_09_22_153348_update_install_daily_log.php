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
        Schema::table('install_daily_log', function (Blueprint $table) {
            $table->dropUnique(['uuid']);
            $table->dropColumn('uuid');
        });
        Schema::table('approval_assignments', function (Blueprint $table) {
            $table->dropColumn('comment');
            $table->unsignedBigInteger('assigned_user_id')->nullable()->comment('簽核人員')->change();
            $table->char('area_no', 1)->nullable()->comment('地區(不確定有無用處)')->change();
            $table->foreign('area_no')->references('area_no')->on('area');
            $table->foreign('status')->references('id')->on('approval_status');
        });
        Schema::table('approval_logs', function (Blueprint $table) {
            $table->integer('back_type')->nullable()->after('back_to_step_id')->comment('退回：1返回我, 2按順序流轉');
        });
        Schema::table('approval_requests', function (Blueprint $table) {
            $table->dropColumn('data');
            $table->foreign('area_no')->references('area_no')->on('area');
        });
        Schema::table('approval_steps_roles', function (Blueprint $table) {
            $table->index('role_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
