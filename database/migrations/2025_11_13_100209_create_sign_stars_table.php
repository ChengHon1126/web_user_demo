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
            $table->tinyInteger('star')->default(0)->after('assigned_role_id')->comment('星星');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('approval_assignments', function (Blueprint $table) {
            $table->dropColumn('star');
        });
    }
};
