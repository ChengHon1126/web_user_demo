<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_sub', function (Blueprint $table) {
            $table->unique('id');
        });
        Schema::table('permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('menu_sub_id')->nullable()->after('type')->comment('關聯的子選單 ID');
            $table->string('action', 20)->nullable()->after('menu_sub_id')->comment('權限動作');
            
            $table->foreign('menu_sub_id')->references('id')->on('menu_sub')->onDelete('cascade');
            $table->index(['menu_sub_id', 'action']);
        });
    }

    public function down(): void
    {
        Schema::table('permissions', function (Blueprint $table) {
            $table->dropForeign(['menu_sub_id']);
            $table->dropColumn(['menu_sub_id', 'action']);
        });
    }
};
