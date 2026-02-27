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
        Schema::table('approval_requests', function (Blueprint $table) {
            $table->string('subject')->nullable()->after('area_no')->comment('主旨');
        });
        Schema::create('approval_actions', function (Blueprint $table) {
            $table->id();
            $table->string('action')->unique()->comment('動作key');
            $table->string('name')->comment('中文名稱');
        });
        DB::statement("ALTER TABLE approval_actions COMMENT = '流程動作';");

        DB::table('approval_actions')->insertOrIgnore([
            ['action' => 'submit',   'name' => '提交'],
            ['action' => 'approved', 'name' => '通過'],
            ['action' => 'back',     'name' => '退回'],
            ['action' => 'rejected', 'name' => '駁回'],
            ['action' => 'transfer', 'name' => '轉他人處理'],
            ['action' => 'add_sign', 'name' => '加簽'],
            ['action' => 'inquiry',  'name' => '詢問意見'],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('approval_requests', function (Blueprint $table) {
            $table->dropColumn('subject');
        });
        Schema::dropIfExists('approval_actions');
    }
};
