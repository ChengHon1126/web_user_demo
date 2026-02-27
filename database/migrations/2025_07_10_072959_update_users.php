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
        // 先改欄位名稱
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('accountid', 'account_id');
        });

        // 再做其他修改
        Schema::table('users', function (Blueprint $table) {
            $table->string('account_id', 50)->comment('工號')->change();
            $table->string('name', 20)->comment('姓名')->change();
            $table->string('tel')->nullable()->comment('電話')->change();            
            $table->string('depart_t8')->nullable()->comment('T8部門編碼')->change();
            $table->string('role_t8')->nullable()->comment('T8職位編碼')->change();
            $table->string('manager_t8')->nullable()->comment('直屬上司(t8)')->change();
            $table->string('creater')->nullable()->comment('創建者')->change();
            $table->string('email', 150)->comment('Email')->change();
            $table->string('password')->comment('密碼')->change();            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 先做欄位屬性還原
        Schema::table('users', function (Blueprint $table) {
            $table->string('account_id', 255)->comment('')->change();
            $table->string('name', 255)->comment('')->change();
            $table->string('tel', 255)->comment('')->change();
            $table->string('depart_t8', 255)->comment('')->change();
            $table->string('role_t8', 255)->comment('')->change();
            $table->string('manager_t8', 255)->comment('')->change();
            $table->string('creater', 255)->comment('')->change();
            $table->string('email', 255)->comment('')->change();
            $table->string('password', 255)->comment('')->change();
        });

        // 再改欄位名稱
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('account_id', 'accountid');
        });
    }
};
