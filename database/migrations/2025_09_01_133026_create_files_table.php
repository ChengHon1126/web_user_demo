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
        Schema::create('files', function (Blueprint $table) {
            $table->id()->comment('檔案ID');

            // 如果檔案是關聯到使用者或其他模型
            $table->morphs('fileable'); // fileable_type + fileable_id

            $table->string('disk', 20)->default('local')->comment('storage disk: local 或 s3');
            $table->string('path', 255)->comment('檔案相對路徑');
            $table->string('filename', 255)->comment('原始檔名');
            $table->string('mime_type', 50)->nullable()->comment('MIME 類型');
            $table->unsignedBigInteger('size')->nullable()->comment('檔案大小 (bytes)');

            // 可選欄位
            $table->string('category', 80)->nullable()->comment('分類，例如 users/images、orders/pdf 等');
            $table->string('hash_name', 255)->nullable()->comment('儲存時的唯一檔名，例如 UUID 或 hash');

            $table->foreignId('created_by')->nullable()->constrained('users')->comment('建立者');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['disk', 'path']);
        });
        DB::statement("ALTER TABLE files COMMENT = '系統檔案資訊表 (支援 local / S3)';");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('files');
    }
};
