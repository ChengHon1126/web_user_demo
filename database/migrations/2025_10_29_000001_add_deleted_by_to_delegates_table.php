<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('delegates', function (Blueprint $table) {
            if (!Schema::hasColumn('delegates', 'deleted_by')) {
                $table->unsignedBigInteger('deleted_by')->nullable()->after('updated_by')->comment('刪除人');
                $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('delegates', function (Blueprint $table) {
            if (Schema::hasColumn('delegates', 'deleted_by')) {
                $table->dropForeign(['deleted_by']);
                $table->dropColumn('deleted_by');
            }
        });
    }
};

