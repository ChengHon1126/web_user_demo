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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique()->comment('品號');
            $table->string('name', 200)->comment('品名');
            $table->string('spec')->nullable()->comment('規格');
            $table->string('barcode', 100)->nullable()->comment('條碼');
            $table->foreignId('category_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->decimal('cost', 15, 4)->default(0)->comment('成本');
            $table->decimal('price', 15, 4)->default(0)->comment('售價');
            $table->decimal('min_stock', 10, 4)->default(0)->comment('最低庫存');
            $table->decimal('max_stock', 10, 4)->default(0)->comment('最高庫存');
            $table->boolean('is_batch')->default(false)->comment('是否批號管理');
            $table->boolean('is_serial')->default(false)->comment('是否序號管理');
            $table->boolean('is_active')->default(true);
            $table->text('remark')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
