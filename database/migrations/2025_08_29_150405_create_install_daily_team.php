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
        Schema::create('install_daily_team', function (Blueprint $table) {
            $table->id();
            $table->integer('wip_id')->comment('大日程id');
            $table->foreignId('user_id')->constrained('users');
            $table->tinyInteger('work_type')->comment('1安裝2試車');
            $table->tinyInteger('user_type')->comment('1班長2組員');
            $table->foreignId('created_by')->nullable()->constrained('users')->comment('建立者');
            $table->foreignId('updated_by')->nullable()->constrained('users')->comment('更新者');
            $table->timestamps();
            $table->softDeletes();
        });
        DB::statement("ALTER TABLE install_daily_team COMMENT = '安裝試車團隊';");

        Schema::table('wipwholestatus_confirm', function (Blueprint $table) {
            $table->foreignId('wip_id')->after('id')->comment('大日程id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('install_daily_team');
    }
};
