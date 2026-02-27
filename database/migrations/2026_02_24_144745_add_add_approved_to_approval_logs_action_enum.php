<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE `approval_logs` MODIFY COLUMN `action` ENUM('submit', 'approved', 'back', 'rejected', 'transfer', 'add_sign', 'inquiry','add_approved') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '動作'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `approval_logs` MODIFY COLUMN `action` ENUM('submit', 'approved', 'back', 'rejected', 'transfer', 'add_sign', 'inquiry') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '動作'");
    }
};
