<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('install_daily_log', function (Blueprint $table) {
            $table->string('uuid', 15)->nullable()->after('log_id');
        });
        
        \DB::table('install_daily_log')->whereNull('uuid')->get()->each(function ($row) {
            \DB::table('install_daily_log')->where('log_id', $row->log_id)->update([
                'uuid' => Str::random(15)
            ]);
        });

        Schema::table('install_daily_log', function (Blueprint $table) {
            $table->unique('uuid');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('install_daily_log', function (Blueprint $table) {
            $table->dropColumn('uuid');
        });
    }
};
