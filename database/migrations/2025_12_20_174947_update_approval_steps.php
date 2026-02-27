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
            $table->boolean('can_skip')->default(false)->after('condition_field')->comment('是否允許跳過此簽核節點');
        });
        Schema::table('approval_steps_roles', function (Blueprint $table) {
            $table->unsignedTinyInteger('special_user')->nullable()->after('form_field')->comment('特殊人員 1:起草人 2:起草人直屬上司 3:上一節點直屬上司');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('approval_steps', function (Blueprint $table) {
            $table->dropColumn('can_skip');
        });
        Schema::table('approval_steps_roles', function (Blueprint $table) {
            $table->dropColumn('special_user');
        });
    }
};
