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
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->string('title', 100)->comment('標題');
            $table->boolean('is_pinned')->comment('是否置頂');
            $table->UnsignedBigInteger('created_by')->nullable()->comment('建立者');
            $table->timestamps();
            $table->softDeletes(); // deleted_at

            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();

            $table->index(['created_by']);

            // 整張表註解（MySQL限定）
            $table->comment('常用表單');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
