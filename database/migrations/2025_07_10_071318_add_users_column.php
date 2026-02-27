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
        Schema::table('users', function (Blueprint $table) {
            $table->string('accountid')->unique()->after('id');
            $table->string('tel')->nullable()->after('name');
            $table->string('depart_t8')->nullable()->after('profile_photo_path');
            $table->string('role_t8')->nullable()->after('depart_t8');
            $table->string('manager_t8')->nullable()->after('role_t8');
            $table->string('creater')->nullable()->after('manager_t8');

            $table->index('manager_t8');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'accountid',
                'tel',
                'depart_t8',
                'role_t8',
                'manager_t8',
                'creater',
            ]);
            $table->dropUnique('users_accountid_unique');
            $table->dropIndex('users_manager_t8_index');
        });
    }
};
