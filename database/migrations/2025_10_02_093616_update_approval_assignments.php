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
            $table->unsignedBigInteger('go_to_assignment_id')->nullable()->after('go_to_step_id')->comment('直接跳回簽核人');
            $table->foreign('go_to_assignment_id')->references('id')->on('approval_assignments');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('approval_assignments', function (Blueprint $table) {
            $table->dropForeign(['go_to_assignment_id']);
            $table->dropColumn('go_to_assignment_id');
        });
    }
};
