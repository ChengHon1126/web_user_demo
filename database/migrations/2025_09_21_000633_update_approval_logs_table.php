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
        Schema::table('approval_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('back_to_step_id')->nullable()->after('action')->comment('回退到步驟');
            $table->enum('action', ['submit', 'approved', 'back', 'rejected', 'transfer', 'add_sign', 'inquiry'])->comment('動作')->change();
            $table->dropColumn('meta');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
