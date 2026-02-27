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
        Schema::table('approval_flow_histories', function (Blueprint $table) {
            $table->string('form_controller',100)->nullable()->after('form_model')->comment('Controller');
            $table->string('form_method',50)->nullable()->after('form_controller')->comment('Controller Method');
            $table->string('form_param_key',50)->nullable()->after('form_method')->comment('Controller Param Key');
            $table->dropColumn('form_route');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('approval_flow_histories', function (Blueprint $table) {
            $table->dropColumn(['form_controller','form_method','form_param_key']);
        });
    }
};
