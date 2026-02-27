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
            $table->unsignedTinyInteger('status')->nullable()->default(0)->after('confirmed3')->comment('狀態');
            $table->foreign('status')
                    ->references('id')
                    ->on('approval_status')
                    ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('install_daily_log', function (Blueprint $table) {
            $table->dropForeign(['status']);
            $table->dropColumn('status');
        });
    }
};
