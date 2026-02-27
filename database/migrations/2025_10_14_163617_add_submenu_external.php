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
        Schema::table('menu_sub', function (Blueprint $table) {
            $table->boolean('is_external')->default(false)->nullable()->after('sub_path')->comment('是否開啟新分頁');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('menu_sub', function (Blueprint $table) {
            $table->dropColumn('is_external');
        });
    }
};
