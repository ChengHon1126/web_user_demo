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
        Schema::table('wipwholestatus_change_arrival_date', function (Blueprint $table) {
            $table->text('change_reason')->nullable()->after('warehouse_id')->comment('更改原因');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wipwholestatus_change_arrival_date', function (Blueprint $table) {
            $table->dropColumn('change_reason');
        });
    }
};
