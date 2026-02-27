<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_job_logs', function (Blueprint $table) {
            $table->id();

            // 排程識別
            $table->string('job_key', 100)->comment('排程唯一識別碼');
            $table->string('job_name')->comment('排程名稱');

            // 執行狀態
            $table->enum('status', ['running', 'success', 'failed'])
                ->comment('執行狀態');

            // 執行時間
            $table->dateTime('started_at')->comment('開始執行時間');
            $table->dateTime('finished_at')->nullable()->comment('結束執行時間');
            $table->integer('duration_ms')->nullable()->comment('執行耗時(毫秒)');

            // 執行結果
            $table->text('message')->nullable()->comment('成功或失敗摘要');
            $table->longText('exception')->nullable()->comment('Exception 堆疊內容');

            // 執行環境
            $table->string('host', 100)->nullable()->comment('執行主機名稱');
            $table->string('created_by', 50)
                ->default('system')
                ->comment('建立來源(system / SCM / WMS)');

            // 失敗後處理
            $table->boolean('retried')->default(false)->comment('是否曾重試');
            $table->dateTime('retried_at')->nullable()->comment('最後一次重試時間');

            // Laravel 稽核時間
            $table->timestamps();   // created_at / updated_at
            $table->softDeletes();  // deleted_at
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_job_logs');
    }
};
