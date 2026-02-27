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
        Schema::create('meeting_links', function (Blueprint $table) {
            $table->id();
            $table->string('meeting_name',50)->comment('會議名稱');
            $table->text('meeting_link')->comment('會議連結');
            $table->text('remark')->comment('備註');
            $table->tinyInteger('meeting_type')->comment('會議類型1.例會2.專案會議3.臨時會議4.其他');
            $table->tinyInteger('weekday')->comment('星期');
            $table->foreignId('created_by')->nullable()->constrained('users')->comment('建立者');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meeting_links');
    }
};
