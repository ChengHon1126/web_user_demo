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
            $table->renameColumn('title_zh', 'sub_name');
            $table->dropColumn('title_en');
            $table->dropColumn('is_visible');
            $table->dropColumn('is_menu');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('menu_sub', function (Blueprint $table) {
            $table->renameColumn('sub_name', 'title_zh');
            $table->string('title_en')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->boolean('is_menu')->default(true);
        });
    }
};
