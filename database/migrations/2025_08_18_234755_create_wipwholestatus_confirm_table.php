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
        Schema::create('wipwholestatus_confirm', function (Blueprint $table) {
            $table->id();
            $table->string('confirm_field', 50)->comment('確認欄位');
            $table->foreignId('confirm_by')->constrained('users')->comment('確認人');
            $table->timestamp('confirm_at')->comment('確認時間');
        });
        DB::statement("ALTER TABLE wipwholestatus_confirm COMMENT = '大日程確認人';");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wipwholestatus_confirm');
    }
};
