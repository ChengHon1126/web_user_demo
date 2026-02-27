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
        Schema::table('wipwholestatus_changes', function (Blueprint $table) {
            $table->tinyInteger('change_type')->default(1)->after('status')->comment('1=變更申請, 2=確認');
        });
        Schema::dropIfExists('wipwholestatus_confirm');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
