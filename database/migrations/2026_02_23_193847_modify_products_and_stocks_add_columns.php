<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. products 補欄位
        Schema::table('products', function (Blueprint $table) {
            $table->string('brand')->nullable()->comment('品牌')->after('name');
            $table->string('refrigerant')->nullable()->comment('冷媒種類')->after('spec');
            $table->string('voltage')->nullable()->comment('電壓規格')->after('refrigerant');
            $table->foreignId('supplier_id')->nullable()->after('category_id')
                ->constrained('suppliers')->nullOnDelete();
        });

        // 2. product_stocks 補 location_id，重建 unique
        Schema::table('product_stocks', function (Blueprint $table) {
            // 先 drop FK
            $table->dropForeign(['product_id']);
            $table->dropForeign(['warehouse_id']);

            // 再 drop 舊 unique
            $table->dropUnique(['product_id', 'warehouse_id']);

            // 加新欄位
            $table->foreignId('location_id')->nullable()->after('warehouse_id')
                ->constrained('locations')->nullOnDelete();

            // 建立新的三欄位 unique
            $table->unique(['product_id', 'warehouse_id', 'location_id']);

            // 重建 FK
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('warehouse_id')->references('id')->on('warehouses')->cascadeOnDelete();
        });

        // 3. product_batches 移除 serial_no，補 location_id
        Schema::table('product_batches', function (Blueprint $table) {
            $table->dropColumn('serial_no');

            $table->foreignId('location_id')->nullable()->after('warehouse_id')
                ->constrained('locations')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['supplier_id']);
            $table->dropColumn(['brand', 'refrigerant', 'voltage', 'supplier_id']);
        });

        // product_stocks 的部分改成這樣
        Schema::table('product_stocks', function (Blueprint $table) {
            // 1. 先 drop FK
            $table->dropForeign(['product_id']);
            $table->dropForeign(['warehouse_id']);

            // 2. 再 drop unique
            $table->dropUnique(['product_id', 'warehouse_id']);

            // 3. 補 location_id
            $table->foreignId('location_id')->nullable()->after('warehouse_id')
                ->constrained('locations')->nullOnDelete();

            // 4. 重建新 unique
            $table->unique(['product_id', 'warehouse_id', 'location_id']);

            // 5. 重建 FK
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('warehouse_id')->references('id')->on('warehouses')->cascadeOnDelete();
        });

        Schema::table('product_batches', function (Blueprint $table) {
            $table->dropForeign(['location_id']);
            $table->dropColumn('location_id');
            $table->string('serial_no', 100)->nullable()->comment('序號');
        });
    }
};
