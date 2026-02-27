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
        Schema::table('approval_steps', function (Blueprint $table) {
            $table->enum('condition_source', ['form', 'api'])->nullable()->after('sync_area')->comment('條件來源');
            $table->string('condition_field', 50)->nullable()->after('condition_source')->comment('條件欄位 (表單欄位名稱或API回傳欄位)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('approval_steps', function (Blueprint $table) {
            $table->dropColumn('condition_source');
            $table->dropColumn('condition_field');
        });
    }
};
