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
        Schema::table('approval_steps', function (Blueprint $table) {
            $table->dropUnique('unique_flow_step');
            $table->dropColumn('step_number');
            $table->unique(['flow_id', 'flow_version', 'step_slug'], 'unique_flow_version_slug');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('approval_steps', function (Blueprint $table) {
            $table->dropUnique('unique_flow_version_slug');
            $table->integer('step_number')->after('flow_version')->comment('步驟順序');
            $table->unique(['flow_id', 'flow_version', 'step_number'], 'unique_flow_version_step');
        });
    }
};
