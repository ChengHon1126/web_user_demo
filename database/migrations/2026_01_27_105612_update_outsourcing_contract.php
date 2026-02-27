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
        Schema::table('outsourcing_contract', function (Blueprint $table) {
            $table->unsignedTinyInteger('change_type')->nullable()->after('org_id')->comment('變更原因')->index();
            $table->text('change_reason')->nullable()->after('change_type')->comment('說明');
            $table->unsignedBigInteger('accounting_id')->nullable()->after('change_reason')->comment('財務負責人')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('outsourcing_contract', function (Blueprint $table) {
            $table->dropColumn('change_type');
            $table->dropColumn('change_reason');
            $table->dropColumn('accounting_id');
        });
    }
};
