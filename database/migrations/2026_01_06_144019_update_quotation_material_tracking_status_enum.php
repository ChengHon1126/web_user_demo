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
        // 先將 completed 狀態更新為 enter_t8
        DB::table('quotation_material_tracking')
            ->where('status', 'completed')
            ->update(['status' => 'enter_t8']);
        
        // 再修改 enum 定義
        DB::statement("ALTER TABLE `quotation_material_tracking` MODIFY COLUMN `status` ENUM('tracking', 'notified', 'enter_t8') DEFAULT 'tracking' COMMENT '追蹤狀態: tracking=追蹤中, notified=已通知, enter_t8=已進入T8'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 先將 enter_t8 改回 completed
        DB::table('quotation_material_tracking')
            ->where('status', 'enter_t8')
            ->update(['status' => 'completed']);
        
        // 再改回原來的 enum
        DB::statement("ALTER TABLE `quotation_material_tracking` MODIFY COLUMN `status` ENUM('tracking', 'notified', 'completed') DEFAULT 'tracking' COMMENT '追蹤狀態: tracking=追蹤中, notified=已通知, completed=已完成(進入T8)'");
    }
};
