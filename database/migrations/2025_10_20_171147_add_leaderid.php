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
        Schema::table('t8_department', function (Blueprint $table) {
            $table->string('leader_id', 15)->nullable()->after('parent_dept_id')->comment('部門負責人');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t8_department', function (Blueprint $table) {
            $table->dropColumn('leader_id');
        });
    }
};
