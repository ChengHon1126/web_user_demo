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
        Schema::create('department', function (Blueprint $table) {
            $table->id();
            $table->string('department_id', 15)->unique()->comment('部門代碼');
            $table->string('department_name', 30)->comment('部門名稱');
            $table->string('leader_id', 20)->index()->comment('部門領導ID');
            $table->string('leader_name', 30)->comment('部門領導名稱');
            $table->string('created_by', 20)->nullable()->comment('建立者');
            $table->string('updated_by', 20)->nullable()->comment('更新者');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('department');
    }
};
