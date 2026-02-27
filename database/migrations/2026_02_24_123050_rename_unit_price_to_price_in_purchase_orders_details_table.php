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
        Schema::table('purchase_orders_details', function (Blueprint $table) {
            $table->renameColumn('unit_price', 'price');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_orders_details', function (Blueprint $table) {
            $table->renameColumn('price', 'unit_price');
        });
    }
};
