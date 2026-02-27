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
        Schema::table('t8_person', function (Blueprint $table) {
            $table->index('sex');
            $table->index('is_active');
            $table->index('created_by');
            $table->index('updated_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t8_person', function (Blueprint $table) {
            $table->dropIndex('t8_person_sex_index');
            $table->dropIndex('t8_person_is_active_index');
            $table->dropIndex('t8_person_created_by_index');
            $table->dropIndex('t8_person_updated_by_index');
        });
    }
};
