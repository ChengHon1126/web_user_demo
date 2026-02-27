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
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('po_no', 20)->comment('合約號')->index();
            
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->date('order_date')->comment('採購日期');
            $table->date('expected_date')->nullable()->comment('預計到貨日');
            $table->date('received_date')->nullable()->comment('實際入庫日');
            $table->decimal('total_amount', 15, 4)->default(0)->comment('採購總金額');
            $table->text('remark')->nullable();
            $table->foreignId('created_by')->constrained('users')->comment('申請人');
            $table->timestamp('created_at')->comment('填寫時間');
            $table->string('dept_id', 10)->comment('申請部門')->nullable();
            $table->unsignedTinyInteger('approval_status')->default(0)->comment('流程狀態');
            $table->unsignedBigInteger('approval_requests_id')->nullable()->comment('申請流程ID');
            $table->softDeletes();
            
            $table->foreign('approval_status')->references('id')->on('approval_status');
            $table->foreign('approval_requests_id')->references('id')->on('approval_requests');
        });
        DB::statement("ALTER TABLE purchase_orders COMMENT = 'purchaseOrders';");

        // 明細表
        Schema::create('purchase_orders_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->integer('qty_ordered')->comment('採購數量');
            $table->integer('qty_received')->default(0)->comment('已入庫數量');
            $table->decimal('unit_price', 15, 4)->default(0)->comment('採購單價');
            $table->decimal('subtotal', 15, 4)->default(0)->comment('小計');
            $table->text('remark')->nullable();
            $table->timestamps();
        });
        DB::statement("ALTER TABLE purchase_orders_details COMMENT = 'purchaseOrders明細';");

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_orders_details');
        Schema::dropIfExists('purchase_orders');
    }
};