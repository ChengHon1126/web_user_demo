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
        Schema::create('wipwholestatus_site_confirmation', function (Blueprint $table) {
            $table->id();
            $table->integer('wip_id')->comment('大日程id');
            $table->json('confirmation')->comment('工務確認項');
            $table->foreignId('created_by')->nullable()->constrained('users')->comment('建立者');
            $table->datetime('created_at')->useCurrent()->comment('建立時間');
        });
        DB::statement("ALTER TABLE wipwholestatus_site_confirmation COMMENT = '工務確認項';");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wipwholestatus_site_confirmation');
    }
};
