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
        Schema::table('announcement', function (Blueprint $table) {
            $table->unsignedTinyInteger('approval_status')->nullable()->comment('流程狀態');
            $table->unsignedBigInteger('approval_requests_id')->nullable()->comment('申請流程ID');
            $table->foreign('approval_status')->references('id')->on('approval_status');
            $table->foreign('approval_requests_id')->references('id')->on('approval_requests');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('announcement', function (Blueprint $table) {
            $table->dropForeign(['approval_status']);
            $table->dropForeign(['approval_requests_id']);
            $table->dropColumn('approval_status');
            $table->dropColumn('approval_requests_id');
        });
    }
};
