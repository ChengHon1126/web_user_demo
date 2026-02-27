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
        Schema::table('files', function (Blueprint $table) {
            $table->string('mime_type',100)->nullable()->comment('MIME 類型')->change();
        });
        Schema::table('wipwholestatus_changes', function (Blueprint $table) {
            $table->string('old_value',100)->nullable()->comment('舊值')->change();
            $table->string('new_value',100)->nullable()->comment('新值')->change();
            $table->text('reason')->nullable()->comment('變更原因')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('files', function (Blueprint $table) {
            $table->string('mime_type',50)->nullable()->comment('MIME 類型')->change();
        });
        Schema::table('wipwholestatus_changes', function (Blueprint $table) {
            $table->string('old_value',50)->nullable()->comment('舊值')->change();
            $table->string('new_value',50)->nullable()->comment('新值')->change();
            $table->string('reason',50)->nullable()->comment('變更原因')->change();
        });
    }
};
