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
        DB::statement('ALTER TABLE `menu_sub` ADD `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT FIRST, ADD INDEX(`id`)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('menu_sub', function (Blueprint $table) {
            $table->dropIndex(['id']);
            $table->dropColumn('id');
        });
    }
};
