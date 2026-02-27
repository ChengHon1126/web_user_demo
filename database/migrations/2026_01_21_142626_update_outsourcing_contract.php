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
        Schema::table('outsourcing_contract', function (Blueprint $table) {
            $table->boolean('is_change')->default(false)->after('id')->comment('是否為變更合約')->index();
            $table->unsignedBigInteger('org_id')->nullable()->after('is_change')->comment('原始合約ID')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('outsourcing_contract', function (Blueprint $table) {
            $table->dropColumn('is_change');
            $table->dropColumn('org_id');
        });
    }
};
