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
        Schema::create('sale_orders', function (Blueprint $table) {
            $table->id();
            $table->string('so_no', 30)->unique()->comment('銷售單號');
            // 客戶資訊
            $table->string('customer_name', 100)->comment('客戶名稱');
            $table->string('customer_phone', 20)->nullable()->comment('客戶電話');
            $table->string('customer_address')->nullable()->comment('客戶地址');

            $table->enum('status', [
                'draft',
                'confirmed',
                'partial',   // 部分出庫
                'shipped',   // 全部出庫
                'cancelled',
            ])->default('draft');

            $table->date('order_date')->comment('銷售日期');
            $table->decimal('total_amount', 15, 4)->default(0);
            $table->char('area_no', 1)->nullable()->comment('分區');
            $table->text('remark')->nullable();

            $table->foreignId('created_by')->constrained('users')->comment('申請人');
            $table->timestamp('created_at')->comment('填寫時間');
            $table->foreignId('updated_by')->constrained('users')->comment('更新人');
            $table->timestamp('updated_at')->comment('更新時間');
            $table->string('dept_id', 10)->comment('申請部門')->nullable();
            $table->unsignedTinyInteger('approval_status')->default(0)->comment('流程狀態');
            $table->unsignedBigInteger('approval_requests_id')->nullable()->comment('申請流程ID');
            $table->softDeletes();

            $table->foreign('approval_status')->references('id')->on('approval_status');
            $table->foreign('approval_requests_id')->references('id')->on('approval_requests');

            $table->index('status');
            $table->index('order_date');
            $table->index('customer_name');
        });
        DB::statement("ALTER TABLE sale_orders COMMENT = '銷售單' ;");

        // 明細表
        Schema::create('sale_orders_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_order_id')->constrained('sale_orders')->cascadeOnDelete();
            $table->foreignId('product_stock_id')->constrained('product_stocks')->cascadeOnDelete();
            $table->integer('qty_ordered')->comment('銷售數量');
            $table->integer('qty_shipped')->default(0)->comment('已出庫數量');
            $table->decimal('price', 15, 4)->default(0)->comment('銷售單價');
            $table->decimal('subtotal', 15, 4)->default(0)->comment('小計');
            $table->text('remark')->nullable();
            $table->timestamps();
        });
        DB::statement("ALTER TABLE sale_orders_details COMMENT = '銷售單明細';");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_orders_details');
        Schema::dropIfExists('sale_orders');
    }
};
