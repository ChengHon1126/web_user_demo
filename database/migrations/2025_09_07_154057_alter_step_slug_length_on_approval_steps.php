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
        Schema::table('approval_steps', function (Blueprint $table) {
            $table->string('step_slug', 20)->change();
            $table->enum('approval_type', [
                'start', 'end', 'single', 'parallel', 'or', 'api', 'conditional', 'decision'
            ])->default('single')->comment('節點類型: single(單人), parallel(會簽), or(擇一), api(API節點), conditional(條件判斷), decision(決策)')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('approval_steps', function (Blueprint $table) {
            $table->integer('step_slug')->change();
        });
    }
};
