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
        Schema::table('approval_assignments', function (Blueprint $table) {
            $table->unsignedBigInteger('back_to_step_id')->nullable()->after('status')->comment('退回的步驟ID');
            $table->integer('back_type')->nullable()->after('back_to_step_id')->comment('退回：1返回我, 2按順序流轉');
            $table->foreign('back_to_step_id')->references('id')->on('approval_steps');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('approval_assignments', function (Blueprint $table) {
            $table->dropForeign(['back_to_step_id']);
            $table->dropColumn('back_to_step_id');
            $table->dropColumn('back_type');
        });
    }
};
