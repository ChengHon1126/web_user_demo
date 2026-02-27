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
        Schema::create('outsourcing_contract_details_reimbursement', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('outsourcing_contract_id')->comment('外包承攬合約ID')->index('idx_ocd_reimbursement_contract_id');
            $table->unsignedBigInteger('outsourcing_contract_detail_id')->comment('外包承攬合約明細ID')->index('idx_ocd_reimbursement_detail_id');
            $table->unsignedTinyInteger('number')->comment('第幾次');
            $table->string('BillNo', 50)->comment('單據編號')->index('idx_ocd_reimbursement_billno');
            $table->unsignedInteger('amount')->comment('報銷金額');
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('outsourcing_contract_id', 'fk_ocd_reimbursement_contract_id')
                ->references('id')
                ->on('outsourcing_contract');
            $table->foreign('outsourcing_contract_detail_id', 'fk_ocd_reimbursement_detail_id')
                ->references('id')
                ->on('outsourcing_contract_details');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('outsourcing_contract_details_reimbursement');
    }
};
