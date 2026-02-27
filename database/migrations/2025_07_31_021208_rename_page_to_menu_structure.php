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
        // Rename tables
        Schema::rename('page_lists', 'menu');
        Schema::rename('page', 'menu_sub');

        // Rename columns in `menu`
        Schema::table('menu', function (Blueprint $table) {
            $table->renameColumn('page_id', 'menu_id');
            $table->renameColumn('name', 'menu_name');
            $table->renameColumn('path', 'menu_path');
            $table->unsignedInteger('menu_seq')->after('menu_path')->default(0); // 新增排序欄位
        });

        // Rename columns in `menu_sub`
        Schema::table('menu_sub', function (Blueprint $table) {
            $table->renameColumn('page_id', 'menu_id');
            $table->renameColumn('seq', 'sub_seq');
            $table->renameColumn('path', 'sub_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert column names in `menu`
        Schema::table('menu', function (Blueprint $table) {
            $table->renameColumn('menu_id', 'page_id');
            $table->renameColumn('menu_name', 'name');
            $table->renameColumn('menu_path', 'path');
            $table->dropColumn('menu_seq');
        });

        // Revert column names in `menu_sub`
        Schema::table('menu_sub', function (Blueprint $table) {
            $table->renameColumn('menu_id', 'page_id');
            $table->renameColumn('sub_seq', 'seq');
            $table->renameColumn('sub_path', 'path');
        });

        // Revert table names
        Schema::rename('menu', 'page_lists');
        Schema::rename('menu_sub', 'page');
    }
};
