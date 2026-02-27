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
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role_t8', 'depart_t8', 'manager_t8', 'tel']);
            $table->boolean('is_sales')->default(false)->after('name')->comment('營業人員');
            $table->boolean('is_warehouse')->default(false)->after('is_sales')->comment('工勘人員');
            $table->boolean('is_maintenance')->default(false)->after('is_warehouse')->comment('維保人員');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_sales', 'is_warehouse']);
        });
    }
};
