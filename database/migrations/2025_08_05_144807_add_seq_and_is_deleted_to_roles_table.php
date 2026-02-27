<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->integer('seq')->default(0)->comment('排序')->after('guard_name');
            $table->boolean('deleted')->default(false)->comment('軟刪除')->after('seq');
        });
    }

    public function down()
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn(['seq', 'deleted']);
        });
    }
};
