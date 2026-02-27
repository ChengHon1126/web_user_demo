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
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->enum('status', ['draft', 'confirmed', 'partial', 'received', 'cancelled'])
                ->default('draft')
                ->after('id');
            $table->integer('updated_by')->constrained('users')->after('created_by')->comment('最後更新人');
            $table->timestamp('updated_at')->after('created_at')->comment('最後更新時間');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn('status');
            $table->dropColumn('updated_by');
            $table->dropColumn('updated_at');
        });
    }
};
