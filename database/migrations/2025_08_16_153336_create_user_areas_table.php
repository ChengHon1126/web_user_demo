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
        Schema::create('users_area', function (Blueprint $table) {
            $table->string('account_id', 20)->comment('工號');
            $table->char('area_no', 1)->comment('區域編號');
            $table->primary(['account_id', 'area_no']);
        });
        DB::statement("ALTER TABLE users_area COMMENT = '員工區域權限';");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users_area');
    }
};
