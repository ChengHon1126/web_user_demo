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
        Schema::create('outsourcing_contract_void', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('void_type')->comment('作廢原因')->index();
            $table->text('void_reason')->nullable()->comment('說明');
            $table->unsignedBigInteger('accounting_id')->nullable()->comment('財務負責人')->index();
            $table->boolean('is_discount')->nullable()->comment('是否折讓')->index();
            $table->string('discount_number', 30)->nullable()->comment('折讓單號');
            $table->unsignedBigInteger('org_id')->comment('作廢合約')->index();
            $table->foreignId('created_by')->constrained('users')->comment('申請人');
            $table->timestamp('created_at')->comment('填寫時間');
            $table->unsignedTinyInteger('approval_status')->default(0)->comment('流程狀態');
            $table->unsignedBigInteger('approval_requests_id')->nullable()->comment('申請流程ID');
            $table->softDeletes();
            $table->foreign('approval_status')->references('id')->on('approval_status');
            $table->foreign('approval_requests_id')->references('id')->on('approval_requests');
            $table->foreign('accounting_id')->references('id')->on('users');
        });
        DB::statement("ALTER TABLE outsourcing_contract_void COMMENT = '外包承攬合約作廢申請';");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('outsourcing_contract_void');
    }
};