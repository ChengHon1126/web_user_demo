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
        Schema::table('install_daily_log_details', function (Blueprint $table) {
            $table->unsignedBigInteger('wip_id')->nullable()->after('log_id');
            $table->index('wip_id');
        });
        Schema::table('approval_requests', function (Blueprint $table) {
            $table->unsignedBigInteger('current_step_id')->nullable()->after('current_step');
            $table->foreign('current_step_id')
                    ->references('id')
                    ->on('approval_steps')
                    ->onDelete('set null');
        });
        Schema::table('approval_assignments', function (Blueprint $table) {
            $table->foreign('assigned_user_id')
                    ->references('id')
                    ->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('install_daily_log_details', function (Blueprint $table) {
            $table->dropIndex(['wip_id']);
            $table->dropColumn('wip_id');
        });
        Schema::table('approval_requests', function (Blueprint $table) {
            $table->dropForeign(['current_step_id']);
            $table->dropColumn('current_step_id');
        });
        Schema::table('approval_assignments', function (Blueprint $table) {
            $table->dropForeign(['assigned_user_id']);
        });
    }
};
