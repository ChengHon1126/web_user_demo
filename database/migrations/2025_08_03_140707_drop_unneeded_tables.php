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
        Schema::dropIfExists('users_character');
        Schema::dropIfExists('character_page_list');
        Schema::dropIfExists('characters');
        Schema::dropIfExists('department');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
