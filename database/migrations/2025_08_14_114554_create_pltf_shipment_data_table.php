<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pltf_shipment_data', function (Blueprint $table) {
            $table->string('contract_no', 15)->nullable()->comment('合約號')->index();
            $table->string('mfg_no', 15)->primary()->comment('作番號');
            $table->string('project_name', 50)->nullable()->comment('項目名稱');
            $table->string('bill_of_lading_no', 20)->nullable()->comment('提單號');
            $table->date('pre_production_date')->nullable()->comment('上海投產日(普來特富: 排產日)');
            $table->date('shipping_date')->nullable()->comment('上海裝櫃日(普來特富: 實際出貨日)');
            $table->date('estimated_departure_date')->nullable()->comment('海運開船日(普來特富: 出港日)');
            $table->string('remarks', 150)->nullable()->comment('備註');
            $table->timestamps();
        });
        
        DB::statement("ALTER TABLE pltf_shipment_data COMMENT = '普萊特富出貨日期';");
    }

    public function down(): void
    {
        Schema::dropIfExists('pltf_shipment_data');
    }
};
