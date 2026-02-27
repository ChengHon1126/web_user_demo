<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * sail artisan make:migration create_outsourcing_contract
     */
    public function up(): void
    {        
        Schema::create('outsourcing_contract', function (Blueprint $table) {
            $table->id();
            $table->string('contract_no',20)->comment('合約號')->index();
            $table->string('outsourcing_contract_no',20)->comment('外包承攬合約號')->index();
            $table->string('custom',20)->comment('客戶');
            $table->decimal('total_cost', 12, 2)->comment('總成本');
            $table->unsignedInteger('total_without_tax')->comment('總金額(未稅)');
            $table->unsignedInteger('total_with_tax')->comment('總金額(含稅)');
            $table->char('area_no', 1)->comment('作番分區')->index();
            $table->string('contract_type_name',10)->comment('合約種類');
            $table->string('address',100)->nullable()->comment('工程地址');
            $table->tinyInteger('total_over_price')->default(0)->comment('超過牌價');
            $table->tinyInteger('total_over_cost')->default(0)->comment('超過成本');
            $table->text('remark')->nullable()->comment('備註');            
            $table->string('BizPartnerId',20)->nullable()->comment('承攬廠商');
            $table->string('BizPartnerName',30)->nullable()->comment('承攬廠商名稱');
            $table->string('LinkMan',20)->nullable()->comment('承攬廠商聯絡人');
            $table->string('WorkTelNo',20)->nullable()->comment('承攬廠商電話');
            $table->string('ContactAddress',100)->nullable()->comment('承攬廠商地址');
            //$table->unsignedBigInteger('price_review_id')->nullable()->comment('價審ID');
            $table->foreignId('created_by')->constrained('users')->comment('申請人');
            $table->timestamp('created_at')->comment('填寫時間');
            $table->string('dept_id', 10)->comment('申請部門')->nullable();
            $table->string('fd_id', 36)->comment('藍凌流程ID')->nullable();
            $table->boolean('status')->default(true)->comment('狀態');
            $table->unsignedTinyInteger('approval_status')->default(0)->comment('流程狀態');
            $table->unsignedBigInteger('approval_requests_id')->nullable()->comment('申請流程ID');
            $table->softDeletes();
            $table->foreign('approval_status')->references('id')->on('approval_status');
            $table->foreign('approval_requests_id')->references('id')->on('approval_requests');
        });
        DB::statement("ALTER TABLE outsourcing_contract COMMENT = '外包承攬合約';");

        Schema::create('outsourcing_contract_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->constrained('outsourcing_contract', 'id')->comment('主表ID');
            $table->unsignedBigInteger('wip_id')->comment('大日程ID')->index();
            $table->string('facility_no',15)->comment('作番號');
            $table->string('spec',30)->comment('規格');
            $table->string('renovate_name',10)->nullable()->comment('汰改種類');
            $table->string('type',5)->comment('發包種類');
            $table->unsignedInteger('price_with_tax')->comment('金額(未稅)');
            $table->unsignedInteger('price_without_tax')->comment('金額(含稅)');
            $table->unsignedInteger('cost_limit')->comment('成本');
            $table->tinyInteger('over_cost')->default(0)->comment('超過成本');
            $table->unsignedInteger('first_payment')->comment('第一次%');
            $table->unsignedInteger('second_payment')->comment('第二次%');
            $table->unsignedInteger('third_payment')->comment('第三次%');
            $table->unsignedInteger('first_payment_amount')->comment('第一次金額');
            $table->unsignedInteger('second_payment_amount')->comment('第二次金額');
            $table->unsignedInteger('third_payment_amount')->comment('第三次金額');
        });
        DB::statement("ALTER TABLE outsourcing_contract_details COMMENT = '外包承攬合約明細';");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('outsourcing_contract_details');
        Schema::dropIfExists('outsourcing_contract');
    }
};
