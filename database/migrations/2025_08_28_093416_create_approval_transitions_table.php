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
            $table->enum('approval_type', [
                'start', 'end', 'single', 'parallel', 'or', 'api', 'conditional'
            ])->default('single')->comment('節點類型: single(單人), parallel(會簽), or(擇一), api(API節點), conditional(條件判斷)')->change();
        });

        Schema::create('approval_transitions', function (Blueprint $table) {
            $table->id()->comment('轉移ID');
            $table->foreignId('flow_id')->constrained('approval_flows')->comment('所屬流程ID');
            $table->unsignedInteger('flow_version')->default(1)->comment('流程版本');

            $table->foreignId('from_step_id')->constrained('approval_steps')->comment('來源步驟ID');
            $table->foreignId('to_step_id')->constrained('approval_steps')->comment('目標步驟ID');

            // 條件來源：form=表單欄位 / api=API回傳值
            $table->enum('condition_source', ['form', 'api'])->nullable()->comment('條件來源');
            // 條件判斷
            $table->string('condition_field', 50)->nullable()->comment('條件欄位 (表單欄位名稱或API回傳欄位)');
            $table->string('condition_operator', 20)->nullable()->comment('運算子: =, !=, >, <, >=, <=, in, not_in');
            $table->string('condition_value', 20)->nullable()->comment('比對值 (字串/數字/JSON)');
            $table->unsignedInteger('condition_priority')->nullable()->comment('條件優先順序，小的先判斷');

            $table->timestamps();
            $table->softDeletes();

            $table->index(['flow_id', 'flow_version', 'from_step_id'], 'idx_flow_from_step');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approval_transitions');
        Schema::table('approval_steps', function (Blueprint $table) {
            $table->enum('approval_type', [
                'start', 'end', 'single', 'parallel', 'or'
            ])->default('single')->comment('節點類型: single(單人), parallel(會簽), or(擇一)')->change();
        });
    }
};
