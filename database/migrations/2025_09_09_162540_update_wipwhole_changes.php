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
            $table->string('contract_no',20)->nullable()->comment('合約號')->after('wip_id');
            $table->string('facility_no',20)->nullable()->comment('作番號')->after('contract_no');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wipwholestatus_changes', function (Blueprint $table) {
            $table->dropColumn(['contract_no', 'facility_no']);
        });
    }
};
