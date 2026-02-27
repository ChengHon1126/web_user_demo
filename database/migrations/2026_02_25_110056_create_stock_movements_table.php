<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint; // ✅ 正確
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();

            // 產品 & 位置
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();

            // 序號（序號產品才有）
            $table->foreignId('serial_id')->nullable()->constrained('product_serials')->nullOnDelete();

            // 異動類型
            $table->enum('type', [
                'stock_in',       // 採購入庫
                'stock_out',      // 銷售出庫
                'transfer_in',    // 調撥入
                'transfer_out',   // 調撥出
                'count_adjust',   // 盤點調整
            ]);

            // 來源單據（多型態關聯）
            $table->string('ref_type')->nullable()->comment('來源單據類型，例如：StockInOrder');
            $table->unsignedBigInteger('ref_id')->nullable()->comment('來源單據ID');

            // 數量變化
            $table->decimal('qty_before', 10, 4)->comment('異動前數量');
            $table->decimal('qty_change', 10, 4)->comment('異動數量，正=入 負=出');
            $table->decimal('qty_after', 10, 4)->comment('異動後數量');

            // 操作人
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->text('remark')->nullable();
            $table->timestamps();

            // 索引
            $table->index(['ref_type', 'ref_id']);
            $table->index(['product_id', 'created_at']);
            $table->index(['warehouse_id', 'created_at']);
        });

        DB::statement("ALTER TABLE stock_movements COMMENT = '庫存異動流水帳';");
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
