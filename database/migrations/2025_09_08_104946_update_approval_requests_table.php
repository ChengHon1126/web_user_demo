<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('approval_requests', function (Blueprint $table) {
            $table->dropIndex('approval_requests_status_index');
            $table->dropIndex('approval_requests_model_id_index');
            $table->dropColumn('meta');
            $table->dropColumn('model_id');
            $table->morphs('model');
            $table->string('current_step',20)->nullable()->comment('目前進行到的步驟 step_slug')->change();
            $table->foreign('status')
                    ->references('id')
                    ->on('approval_status')
                    ->onUpdate('cascade')
                    ->onDelete('restrict');
        });
        Schema::table('approval_steps_roles', function (Blueprint $table) {
            $table->dropColumn('area_no');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('approval_requests', function (Blueprint $table) {
            $table->timestamp('submitted_at')->nullable();
            $table->string('meta')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->dropMorphs('model');
            $table->dropColumn('current_step');
        });
        Schema::table('approval_steps_roles', function (Blueprint $table) {
            $table->char('area_no', 1)->nullable();
        });
    }
};