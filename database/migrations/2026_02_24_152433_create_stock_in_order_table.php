<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 主表
        Schema::create('stock_in_orders', function (Blueprint $table) {
            $table->id();

            $table->string('si_no', 30)->unique()->comment('入庫單號');
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            // $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->date('in_date')->comment('入庫日期');
            $table->text('remark')->nullable();

            $table->char('area_no', 1)->comment('分區')->index();
            $table->foreignId('created_by')->constrained('users')->comment('申請人');
            $table->timestamp('created_at')->comment('填寫時間');
            $table->string('dept_id', 10)->comment('申請部門')->nullable();
            $table->unsignedTinyInteger('approval_status')->default(0)->comment('流程狀態');
            $table->unsignedBigInteger('approval_requests_id')->nullable()->comment('申請流程ID');
            $table->softDeletes();

            $table->foreign('approval_status')->references('id')->on('approval_status');
            $table->foreign('approval_requests_id')->references('id')->on('approval_requests');
        });
        DB::statement("ALTER TABLE stock_in_orders COMMENT = '入庫單主檔';");

        // 明細表
        Schema::create('stock_in_order_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_in_order_id')->constrained('stock_in_orders')->cascadeOnDelete();
            $table->foreignId('purchase_order_item_id')->constrained('purchase_orders_details')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->integer('qty_expected')->comment('預計入庫數量');
            $table->integer('qty_actual')->default(0)->comment('實際入庫數量');
            $table->text('remark')->nullable();
            $table->timestamps();
        });
        DB::statement("ALTER TABLE stock_in_order_details COMMENT = '入庫單明細';");

        // 入庫序號明細（確認入庫時輸入）
        Schema::create('stock_in_serials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_in_order_detail_id')->constrained('stock_in_order_details')->cascadeOnDelete();
            $table->foreignId('serial_id')->constrained('product_serials')->cascadeOnDelete();
            $table->timestamps();
        });
        DB::statement("ALTER TABLE stock_in_serials COMMENT = '入庫序號明細';");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_in_serials');
        Schema::dropIfExists('stock_in_order_details');
        Schema::dropIfExists('stock_in_orders');
    }
};
