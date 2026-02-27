<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // approval flows (master)
        Schema::create('approval_flows', function (Blueprint $table) {
            $table->id()->comment('流程ID');
            $table->string('name', 20)->comment('流程名稱');
            $table->string('slug', 20)->unique()->comment('程式內表示用 slug');//命名用來抓取流程用
            $table->unsignedInteger('current_version')->default(1)->comment('目前版本號');
            $table->string('form_route',50)->nullable()->comment('對應表單的路由名稱');
            $table->string('form_model', 50)->comment('此流程對應的表單模型');
            $table->json('flow_definition')->nullable()->comment('流程定義(JSON)');
            $table->unsignedTinyInteger('flow_status')->default(1)->comment('流程狀態，0草稿1.已發布2.停用');
            $table->foreignId('created_by')->nullable()->constrained('users')->comment('建立者');
            $table->foreignId('updated_by')->nullable()->constrained('users')->comment('更新者');
            $table->foreignId('published_by')->nullable()->constrained('users')->comment('發佈者');
            $table->timestamps();
            $table->timestamp('published_at')->nullable()->comment('發佈時間');
            $table->softDeletes();
        });
        DB::statement("ALTER TABLE approval_flows COMMENT = '簽核流程主表';");

        // approval steps (definition for a flow)
        Schema::create('approval_steps', function (Blueprint $table) {
            $table->id()->comment('步驟ID');
            $table->foreignId('flow_id')->constrained('approval_flows')->comment('所屬流程ID');
            $table->unsignedInteger('flow_version')->default(1)->comment('流程版本');
            $table->unsignedInteger('step_number')->comment('步驟順序 (同一流程唯一)');
            $table->unsignedInteger('step_slug')->comment('步驟識別');//START,END,N1,N2,C1
            $table->string('step_name', 50)->comment('節點名稱');
            $table->enum('approval_type', ['start','end','single', 'parallel', 'or'])->default('single')->comment('節點類型: single(單人), parallel(會簽), or(擇一)');
            //$table->boolean('allow_delegate')->default(true)->comment('是否允許代理簽核');
            $table->boolean('sync_area')->default(false)->comment('自動判斷地區');
            $table->boolean('send_api')->default(false)->comment('是否發送API');
            $table->enum('api_method', ['GET', 'POST', 'PUT', 'DELETE'])->nullable()->comment('請求方式');
            $table->string('api_url',200)->nullable()->comment('請求URL');
            $table->string('api_params',50)->nullable()->comment('請求參數');
            $table->string('api_comment',50)->nullable()->comment('請求說明');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['flow_id', 'flow_version', 'step_number'], 'unique_flow_step');
            $table->index(['flow_id', 'flow_version']);
        });
        DB::statement("ALTER TABLE approval_steps COMMENT = '簽核流程步驟設定';");

        // approval step -> role mapping (which roles can sign a step)
        Schema::create('approval_steps_roles', function (Blueprint $table) {
            $table->id()->comment('步驟角色ID');
            $table->foreignId('step_id')->constrained('approval_steps')->comment('所屬步驟ID');
            $table->tinyInteger('role_type')->default(1)->comment('1=角色, 2=指定user, 3=表單欄位');
            $table->foreignId('role_id')->nullable()->constrained('roles')->comment('簽核角色ID');
            $table->foreignId('user_id')->nullable()->constrained('users')->comment('若為指定user，這裡存user_id');
            $table->string('form_field', 50)->nullable()->comment('若為表單欄位指定，這裡存欄位名稱');
            $table->char('area_no', 1)->nullable()->comment('區域編號；null 表示適用所有區域');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['step_id', 'role_id', 'form_field'], 'unique_step_role_field');
        });
        DB::statement("ALTER TABLE approval_steps_roles COMMENT = '指定可簽核角色';");

        // approval requests (instances bound to app models)
        Schema::create('approval_requests', function (Blueprint $table) {
            $table->id()->comment('申請單ID');
            $table->foreignId('flow_id')->constrained('approval_flows')->comment('流程ID');
            $table->unsignedInteger('flow_version');
            //$table->string('model_type')->comment('綁定模型類型,用來存關聯的資料表模型 例如(App\Models\LeaveRequest)');
            $table->unsignedBigInteger('model_id')->comment('綁定模型ID,關聯資料表的id');
            $table->char('area_no', 1)->nullable()->comment('案件區域編號 (用於挑選該區域的簽核角色)');

            // 使用數字狀態 (搭配 enum 處理)
            $table->unsignedTinyInteger('status')->default(1)->comment('狀態代碼: 0=draft,1=pending,2=in_progress,3=approved,4=rejected,5=cancelled');

            $table->unsignedInteger('current_step')->nullable()->comment('目前進行到的步驟 step_number');
            $table->foreignId('created_by')->nullable()->constrained('users')->comment('申請人');
            $table->timestamp('submitted_at')->nullable()->comment('送出時間');
            $table->timestamp('completed_at')->nullable()->comment('完成時間');

            $table->json('data')->nullable()->comment('申請單表單資料快照');
            $table->json('meta')->nullable()->comment('額外 metadata');

            $table->timestamps();
            $table->softDeletes();

            $table->index('model_id');
            $table->index('status');
        });
        DB::statement("ALTER TABLE approval_requests COMMENT = '簽核申請單';");

        // approval assignments (per-request per-step per-approver record)
        // 這是支援會簽、擇一(single/or)等關鍵表格
        Schema::create('approval_assignments', function (Blueprint $table) {
            $table->id()->comment('指派ID');
            $table->foreignId('request_id')->constrained('approval_requests')->comment('申請單ID');
            $table->foreignId('step_id')->constrained('approval_steps')->comment('步驟ID');

            // 指派可以是 user 或 role
            $table->unsignedBigInteger('assigned_user_id')->nullable()->comment('指定簽核者 user_id (直接指定單人)');
            $table->foreignId('assigned_role_id')->nullable()->constrained('roles')->comment('指定簽核角色 role_id (若為 role, 可指派給該 role 下的任一人簽核)');
            $table->char('area_no', 1)->nullable()->comment('assignment 適用區域 (null = 跟 request 或通用)');

            $table->unsignedTinyInteger('status')->default(1)->comment('指派狀態: 1=pending,3=approved,4=rejected,7=delegated');
            $table->foreignId('acted_by')->nullable()->constrained('users')->comment('實際簽核者');
            $table->text('comment')->nullable()->comment('簽核意見/備註');
            $table->timestamp('acted_at')->nullable()->comment('簽核時間');

            $table->timestamps();
            $table->softDeletes();

            $table->index(['request_id', 'step_id']);
        });
        DB::statement("ALTER TABLE approval_assignments COMMENT = '每個申請單、步驟分配到的簽核任務 (支援會簽與擇一)';");

        // approval logs (歷史軌跡，保留所有簽核步驟的動作記錄)
        Schema::create('approval_logs', function (Blueprint $table) {
            $table->id()->comment('簽核紀錄ID');
            $table->foreignId('request_id')->constrained('approval_requests')->comment('申請單ID');
            $table->foreignId('step_id')->constrained('approval_steps')->comment('步驟ID');
            $table->foreignId('assignment_id')->nullable()->constrained('approval_assignments')->comment('如果由 assignment 產生，關聯回來');
            $table->foreignId('user_id')->constrained('users')->comment('簽核者ID');
            $table->enum('action', ['approve', 'reject', 'delegate', 'submit', 'cancel'])->comment('動作');
            $table->text('comment')->nullable()->comment('簽核意見');
            $table->json('meta')->nullable()->comment('附加資料');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['request_id', 'step_id', 'user_id']);
        });
        DB::statement("ALTER TABLE approval_logs COMMENT = '簽核歷史紀錄';");

        // user delegations (代理設定)
        Schema::create('approval_delegations', function (Blueprint $table) {
            $table->id()->comment('代理ID');
            $table->foreignId('user_id')->constrained('users')->comment('被代理人 (原本該簽核的人)');
            $table->foreignId('delegate_user_id')->constrained('users')->comment('代理人 (簽核時可替代)');
            $table->timestamp('start_at')->nullable()->comment('代理開始時間');
            $table->timestamp('end_at')->nullable()->comment('代理結束時間');
            $table->boolean('active')->default(true)->comment('是否啟用');
            $table->json('meta')->nullable()->comment('限制條件，例如只代理某些 flow_id');
            $table->timestamps();
            $table->softDeletes();
        });
        DB::statement("ALTER TABLE approval_delegations COMMENT = '簽核代理設定';");

        // flow history / versions
        Schema::create('approval_flow_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_flow_id')->constrained('approval_flows');
            $table->unsignedInteger('version')->comment('發布版本');
            $table->string('name',20)->nullable()->comment('當時的名稱');
            $table->string('form_route',50)->nullable()->comment('當時的路由');
            $table->string('form_model', 50)->nullable()->comment('當時的模型');
            $table->json('flow_definition')->nullable()->comment('當時的流程(JSON)');
            $table->foreignId('published_by')->nullable()->constrained('users')->comment('發佈人');
            $table->timestamp('published_at')->nullable()->comment('發佈時間');
        });
        DB::statement("ALTER TABLE approval_flow_histories COMMENT = '流程修改紀錄';");

        // 
        Schema::create('approval_status', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('status_name', 10)->comment('狀態名稱');
        });
        DB::statement("ALTER TABLE approval_status COMMENT = '流程狀態';");

        DB::table('approval_status')->insertOrIgnore([
            ['id' => 0, 'status_name' => '草稿'],
            ['id' => 1, 'status_name' => '待審核'],
            ['id' => 2, 'status_name' => '審核中'],
            ['id' => 3, 'status_name' => '已通過'],
            ['id' => 4, 'status_name' => '已駁回'],
            ['id' => 5, 'status_name' => '已取消'],
        ]);

        Schema::create('install_daily_log', function (Blueprint $table) {
            $table->id('log_id');
            $table->date('apply_date')->comment('申報日期');
            $table->char('area_no', 1)->comment('分區')->index();
            $table->boolean('confirmed1')->default(false)->comment('安全帶掛勾-正確');
            $table->boolean('confirmed2')->default(false)->comment('安全帽配戴-正確');
            $table->boolean('confirmed3')->default(false)->comment('電源開關-正確');
            $table->foreignId('created_by')->constrained('users')->comment('作業員');
            $table->timestamp('created_at')->comment('填寫時間');
            $table->foreignId('approval_requests_id')->nullable()->constrained('approval_requests')->comment('申請流程ID');
            $table->softDeletes();
        });
        DB::statement("ALTER TABLE install_daily_log COMMENT = '裝試機汰改日誌';");

        Schema::create('install_daily_log_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('log_id')->constrained('install_daily_log', 'log_id')->comment('日誌ID');
            $table->string('facility_no',20)->comment('作番號')->index();
            $table->tinyInteger('work_type')->comment('類別(1安裝, 2試車)')->index();
            $table->integer('standard_hours')->comment('標準工時');
            $table->char('stage', 1)->comment('階段(ABCDE)')->index();
            $table->boolean('is_completed')->comment('是否完成')->index();
            $table->integer('hours')->comment('工時');
            $table->softDeletes();
        });
        DB::statement("ALTER TABLE install_daily_log_details COMMENT = '裝試機汰改日誌明細';");
    }

    public function down(): void
    {        
        Schema::dropIfExists('install_daily_log_details');
        Schema::dropIfExists('install_daily_log');
        Schema::dropIfExists('approval_status');
        Schema::dropIfExists('approval_flow_histories');
        Schema::dropIfExists('approval_delegations');
        Schema::dropIfExists('approval_logs');
        Schema::dropIfExists('approval_assignments');
        Schema::dropIfExists('approval_requests');
        Schema::dropIfExists('approval_steps_roles');
        Schema::dropIfExists('approval_steps');
        Schema::dropIfExists('approval_flows');
    }
};
