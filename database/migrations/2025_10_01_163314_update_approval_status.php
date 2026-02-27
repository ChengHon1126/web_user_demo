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
        DB::table('approval_status')->insertOrIgnore([
            ['id' => 0, 'status_name' => '草稿'],
            ['id' => 1, 'status_name' => '待審核'],
            ['id' => 2, 'status_name' => '審核中'],
            ['id' => 3, 'status_name' => '已通過'],
            ['id' => 4, 'status_name' => '已駁回'],
            ['id' => 5, 'status_name' => '已作廢'],
            ['id' => 6, 'status_name' => '已退回'],
            ['id' => 7, 'status_name' => '已轉他人處理'],
            ['id' => 8, 'status_name' => '加簽中'],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
