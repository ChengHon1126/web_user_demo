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
        Schema::table('wipwholestatus_changes', function (Blueprint $table) {
            $table->boolean('first_status')->default(false)->nullable()->comment('初審狀態');
            $table->unsignedBigInteger('first_approver_id')->nullable()->comment('初審人');
            $table->timestamp('first_approved_at')->nullable()->comment('初審時間');
            $table->foreign('first_approver_id')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wipwholestatus_changes', function (Blueprint $table) {
            $table->dropForeign(['first_approver_id']);
            $table->dropColumn('first_status');
            $table->dropColumn('first_approver_id');
            $table->dropColumn('first_approved_at');
        });
    }
};
