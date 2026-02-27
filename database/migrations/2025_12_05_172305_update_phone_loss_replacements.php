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
        Schema::table('phone_loss_replacements', function (Blueprint $table) {
            $table->renameColumn('creator_id', 'created_by');
            $table->foreignId('it_user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('phone_loss_replacements', function (Blueprint $table) {
            $table->renameColumn('created_by', 'creator_id');
            $table->dropForeign(['it_user_id']);
            $table->dropColumn('it_user_id');
        });
    }
};
