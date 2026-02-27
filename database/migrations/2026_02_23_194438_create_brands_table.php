<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. 建立 brands 表
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique()->comment('品牌名稱');
            $table->string('name_en', 100)->nullable()->comment('英文名稱');
            $table->string('country')->nullable()->comment('產地國家');
            $table->boolean('is_active')->default(true);
            $table->text('remark')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        // 2. products 的 brand 欄位從字串改為 FK
        Schema::table('products', function (Blueprint $table) {
            // 先移除舊的字串欄位
            $table->dropColumn('brand');

            // 補上 brand_id FK
            $table->foreignId('brand_id')->nullable()->after('supplier_id')
                  ->constrained('brands')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['brand_id']);
            $table->dropColumn('brand_id');
            $table->string('brand')->nullable()->comment('品牌')->after('name');
        });

        Schema::dropIfExists('brands');
    }
};