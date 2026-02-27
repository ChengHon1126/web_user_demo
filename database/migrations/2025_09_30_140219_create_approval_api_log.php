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
        Schema::create('approval_api_log', function (Blueprint $table) {
            $table->id();
            
            // 關聯到簽核 request
            $table->unsignedBigInteger('request_id')->nullable();
            $table->unsignedBigInteger('step_id')->nullable(); // 哪個節點
            $table->unsignedBigInteger('model_id')->nullable(); // 主要資料 ID
            $table->string('model_type')->nullable();           // 多型資料表名稱
            
            // API 呼叫資訊
            $table->enum('api_method', ['GET', 'POST', 'PUT', 'DELETE'])->nullable()->comment('請求方式');
            $table->text('api_url');            // API URL 或相對路徑
            $table->json('api_params')->nullable(); // 請求參數 JSON
            $table->json('api_headers')->nullable(); // 可選：Header
            
            // API 回應資訊
            $table->integer('response_status')->nullable()->comment('HTTP 狀態碼'); // HTTP 狀態碼
            $table->longText('response_body')->nullable()->comment('回應內容');  // 回應內容
            $table->boolean('success')->default(false)->comment('是否成功');     // 是否成功

            $table->timestamps(); // created_at / updated_at
        });
        
        Schema::table('approval_assignments', function (Blueprint $table) {
            $table->dropForeign(['back_to_step_id']);
            $table->dropColumn('back_to_step_id');
            $table->dropColumn('back_type');
            $table->unsignedBigInteger('go_to_step_id')->nullable()->after('status')->comment('直接跳到步驟ID');
            $table->foreign('go_to_step_id')->references('id')->on('approval_steps');
        });
        
        Schema::table('approval_steps', function (Blueprint $table) {
            $table->json('api_params')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approval_api_log');
    }
};
