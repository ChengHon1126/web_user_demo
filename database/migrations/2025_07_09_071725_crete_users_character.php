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
        Schema::create('users_character', function (Blueprint $table) {
            $table->id();
            $table->string('account_id', 20)->comment('account ID');
            $table->string('character_id', 20)->comment('character ID');
            $table->timestamps();

            // 可以考慮加入複合索引或外鍵約束
            $table->index(['account_id', 'character_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users_character');
    }
};
