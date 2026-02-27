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
        // T8 部門資料表 comDepartment
        Schema::create('t8_department', function (Blueprint $table) {
            $table->string('dept_id', 15)->primary()->comment('部門代碼');// DeptId
            $table->string('dept_name', 50)->nullable()->comment('部門名稱');// DeptName
            $table->string('parent_dept_id', 15)->nullable()->comment('上層部門代碼');// ParentDeptId
            $table->boolean('is_active')->default(true)->comment('是否啟用');//IsInUsed
            $table->string('created_by', 20)->nullable()->comment('建立人員');// CreatorId
            $table->timestamp('created_at')->nullable()->comment('建立時間');// CreateTime
            $table->string('updated_by', 20)->nullable()->comment('更新人員');// LastOperatorId
            $table->timestamp('updated_at')->nullable()->comment('更新時間');// LastOperateTime
            
            $table->index(['dept_id', 'is_active']);
        });

        // T8 職稱資料表 comPost
        Schema::create('t8_post', function (Blueprint $table) {
            $table->string('post_id', 15)->primary()->comment('職稱代碼');// PostId
            $table->string('post_name', 50)->nullable()->comment('職稱名稱');// PostName
            $table->integer('post_level')->default(0)->comment('職級');
            $table->boolean('is_active')->default(true)->comment('是否啟用');//IsInUsed
            $table->string('created_by', 20)->nullable()->comment('建立人員');// CreatorId
            $table->timestamp('created_at')->nullable()->comment('建立時間');// CreateTime
            $table->string('updated_by', 20)->nullable()->comment('更新人員');// LastOperatorId
            $table->timestamp('updated_at')->nullable()->comment('更新時間');// LastOperateTime

            $table->index(['post_id', 'is_active']);
        });

        // T8 人員資料表 comPerson comGroupPerson
        Schema::create('t8_person', function (Blueprint $table) {
            $table->string('person_id', 20)->primary()->comment('人員代碼');// PersonId
            $table->string('person_name', 50)->nullable()->comment('姓名');// PersonName
            $table->string('dept_id', 15)->nullable()->comment('部門代碼');// DeptId
            $table->string('post_id', 15)->nullable()->comment('職稱代碼');// PostId
            $table->date('induction_date')->nullable()->comment('到職日期'); //InductionDate
            $table->date('dimission_date')->nullable()->comment('離職日期'); //DimissionDate
            $table->boolean('sex')->nullable()->comment('性別');// Sex
            $table->date('birthday')->nullable()->comment('出生日期');// Birthday
            $table->boolean('married_status')->nullable()->comment('婚姻狀態');// MarriedStatus
            $table->string('phone', 20)->nullable()->comment('電話');// Phone
            $table->string('email', 150)->nullable()->comment('電子信箱');// EMail
            $table->boolean('is_active')->default(true)->comment('是否啟用');//IsInUsed
            $table->string('created_by', 20)->nullable()->comment('建立人員');// CreatorId
            $table->timestamp('created_at')->nullable()->comment('建立時間');// CreateTime
            $table->string('updated_by', 20)->nullable()->comment('更新人員');// LastOperatorId
            $table->timestamp('updated_at')->nullable()->comment('更新時間');// LastOperateTime
            
            // 索引
            $table->index(['person_id', 'is_active']);
            $table->index('dept_id');
            $table->index('post_id');
            $table->index('dimission_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t8_person');
        Schema::dropIfExists('t8_post');
        Schema::dropIfExists('t8_department');
    }
};
