<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('menu_sub', function (Blueprint $table) {
            // 先移除 AUTO_INCREMENT 屬性
            $table->unsignedBigInteger('id')->change();
        });

        Schema::table('menu_sub', function (Blueprint $table) {
            // 然後移除主鍵
            $table->dropPrimary(['id']);
        });

        Schema::table('menu_sub', function (Blueprint $table) {
            // 移除 id 欄位
            $table->dropColumn('id');
        });

        Schema::table('menu_sub', function (Blueprint $table) {
            // 設定複合主鍵
            $table->primary(['menu_id', 'sub_seq']);
        });
    }

    public function down()
    {
        Schema::table('menu_sub', function (Blueprint $table) {
            // 移除複合主鍵
            $table->dropPrimary(['menu_id', 'sub_seq']);
        });

        Schema::table('menu_sub', function (Blueprint $table) {
            // 重新加入 id 主鍵
            $table->id()->first();
        });
    }
};
