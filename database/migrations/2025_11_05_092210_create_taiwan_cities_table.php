<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // 🏙️ 縣市表
        Schema::create('taiwan_cities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 20)->comment('縣市名稱');
            $table->string('code', 10)->comment('郵遞區號代碼');
            $table->string('area_no', 5)->nullable()->comment('區域編號 (N/T/C/Y/J/K)');
            $table->unsignedTinyInteger('sort_order')->default(0)->comment('排序');
            $table->boolean('is_active')->default(true)->comment('是否啟用');
            $table->timestamps();
            $table->softDeletes();

            // 索引
            $table->index('code');
            $table->index('area_no');
            $table->index(['is_active', 'sort_order']);
        });

        // 🏘️ 區域表
        Schema::create('taiwan_regions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->constrained('taiwan_cities')->onDelete('cascade')->comment('縣市ID');
            $table->string('name', 20)->comment('區域名稱');
            $table->string('code', 10)->comment('郵遞區號');
            $table->unsignedTinyInteger('sort_order')->default(0)->comment('排序');
            $table->boolean('is_active')->default(true)->comment('是否啟用');
            $table->timestamps();
            $table->softDeletes();

            // 索引
            $table->index('city_id');
            $table->index('code');
            $table->unique(['city_id', 'code'], 'unique_city_region_code');
            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('taiwan_regions');
        Schema::dropIfExists('taiwan_cities');
    }
};
