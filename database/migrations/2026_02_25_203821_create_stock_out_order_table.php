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
        Schema::create('stock_out_order', function (Blueprint $table) {
            $table->id();
            $table->string('out_no', 30)->unique()->comment('出庫單號');
            $table->foreignId('sale_order_id')->constrained('sale_orders')->cascadeOnDelete();

            $table->enum('status', [
                'pending',    // 待確認
                'confirmed',  // 倉管已確認
                'completed',  // 已完成出庫
                'cancelled',
            ])->default('pending');

            $table->date('out_date')->comment('出庫日期');
            $table->text('remark')->nullable();
            
            $table->char('area_no', 1)->comment('作番分區')->index();
            $table->foreignId('created_by')->constrained('users')->comment('申請人');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('dept_id', 10)->comment('申請部門')->nullable();
            $table->unsignedTinyInteger('approval_status')->default(0)->comment('流程狀態');
            $table->unsignedBigInteger('approval_requests_id')->nullable()->comment('申請流程ID');
            $table->timestamps();   
            $table->softDeletes(); 

            $table->index('status');
            $table->index('out_date');

                       
            $table->foreign('approval_status')->references('id')->on('approval_status');
            $table->foreign('approval_requests_id')->references('id')->on('approval_requests');
        });
        DB::statement("ALTER TABLE stock_out_order COMMENT = '出庫單';");

        // 明細表
        Schema::create('stock_out_order_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_out_order_id')->constrained('stock_out_order')->cascadeOnDelete();
            $table->foreignId('sale_orders_detail_id')->constrained('sale_orders_details')->cascadeOnDelete();
            $table->foreignId('product_stock_id')->constrained('product_stocks')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->integer('qty_expected')->comment('預計出庫數量');
            $table->integer('qty_actual')->default(0)->comment('實際出庫數量');
            $table->text('remark')->nullable();
            $table->timestamps();
        });


        DB::statement("ALTER TABLE stock_out_order_details COMMENT = '出庫明細';");

        // 出庫序號明細（出庫完成時系統自動寫入）
        Schema::create('stock_out_serials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_out_order_detail_id')
                  ->constrained('stock_out_order_details')->cascadeOnDelete();
            $table->foreignId('serial_id')
                  ->constrained('product_serials')->cascadeOnDelete();
            $table->timestamps();
        });
        DB::statement("ALTER TABLE stock_out_serials COMMENT = '出庫序號明細';");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_out_serials');
        Schema::dropIfExists('stock_out_order_details');
        Schema::dropIfExists('stock_out_order');
    }
};