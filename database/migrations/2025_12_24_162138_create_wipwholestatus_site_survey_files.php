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
        Schema::create('wipwholestatus_site_survey_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('wip_id')->comment('大日程ID')->index();
            $table->string('contract_type',1)->comment('合約種類');
            //$table->string('contract_type_name',10)->comment('合約種類名稱');
            $table->string('contract_no',20)->comment('合約號')->index();
            $table->string('custom',20)->comment('客戶');
            $table->boolean('isNewMA')->comment('是否新梯或MA');
            $table->string('facility_no',20)->comment('作番號')->index();
            $table->unsignedBigInteger('warehouse_id')->comment('工勘人員')->index();
            $table->unsignedBigInteger('sales_id')->comment('營業人員')->index();
            $table->unsignedBigInteger('draftsman_id')->comment('繪圖人員')->index();
            $table->unsignedBigInteger('designer_id')->comment('設計人員')->index();
            $table->unsignedBigInteger('marketing_id')->comment('業務人員')->index();
            $table->string('track_length',10)->comment('軌道長度');
            $table->boolean('product_info')->comment('生產指示');
            $table->foreignId('created_by')->constrained('users')->comment('申請人');
            $table->timestamp('created_at')->comment('填寫時間');
            $table->string('fd_id', 36)->comment('藍凌流程ID')->nullable();
            $table->boolean('status')->default(true)->comment('狀態');
            $table->unsignedTinyInteger('approval_status')->default(0)->comment('流程狀態');
            $table->unsignedBigInteger('approval_requests_id')->nullable()->comment('申請流程ID');
            $table->softDeletes();
            $table->foreign('warehouse_id')->references('id')->on('users');
            $table->foreign('sales_id')->references('id')->on('users');
            $table->foreign('draftsman_id')->references('id')->on('users');
            $table->foreign('designer_id')->references('id')->on('users');
            $table->foreign('marketing_id')->references('id')->on('users');
            $table->foreign('approval_status')->references('id')->on('approval_status');
            $table->foreign('approval_requests_id')->references('id')->on('approval_requests');
        });
        DB::statement("ALTER TABLE wipwholestatus_site_survey_files COMMENT = '工勘資料上傳';");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wipwholestatus_site_survey_files');
    }
};
