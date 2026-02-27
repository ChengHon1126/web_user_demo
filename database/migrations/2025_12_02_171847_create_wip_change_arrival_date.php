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
        Schema::create('wipwholestatus_change_arrival_date', function (Blueprint $table) {
            $table->id();
            $table->string('contract_no',20)->comment('合約號')->index();
            $table->foreignId('sales_id')->constrained('users')->comment('營業人員');
            $table->foreignId('warehouse_id')->constrained('users')->comment('工勘人員');
            $table->foreignId('created_by')->constrained('users')->comment('申請人');
            $table->timestamp('created_at')->comment('填寫時間');
            $table->tinyInteger('approval_status')->default(0)->comment('流程狀態');
            $table->foreignId('approval_requests_id')->nullable()->constrained('approval_requests')->comment('申請流程ID');
            $table->softDeletes();
        });
        DB::statement("ALTER TABLE wipwholestatus_change_arrival_date COMMENT = '批次更改預計出貨日';");

        Schema::create('wipwholestatus_change_arrival_date_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->constrained('wipwholestatus_change_arrival_date', 'id')->comment('主表ID');
            $table->bigInteger('wip_id')->comment('大日程ID')->index();
            $table->string('facility_no',20)->comment('作番號')->index();
            $table->date('original_date')->comment('原始日期');
            $table->date('changed_date')->comment('更改日期');
            //$table->softDeletes();
        });
        DB::statement("ALTER TABLE wipwholestatus_change_arrival_date_details COMMENT = '批次更改預計出貨日明細';");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wipwholestatus_change_arrival_date_details');
        Schema::dropIfExists('wipwholestatus_change_arrival_date');
    }
};
