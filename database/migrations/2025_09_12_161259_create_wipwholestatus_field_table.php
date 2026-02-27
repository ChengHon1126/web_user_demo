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
        Schema::create('wipwholestatus_field', function (Blueprint $table) {
            $table->id();
            $table->string('field_name')->unique()->comment('欄位');
            $table->string('field_label')->comment('欄位中文名稱');
        });

        DB::table('wipwholestatus_field')->insertOrIgnore([
            ['field_name' => 'contractno', 'field_label' => '合約號'],
            ['field_name' => 'facilityno', 'field_label' => '作番號'],
            ['field_name' => 'facility_temp_no', 'field_label' => '號機'],
            ['field_name' => 'custom', 'field_label' => '客戶名稱'],
            ['field_name' => 'contractno_type', 'field_label' => '類型'],
            ['field_name' => 'renovate_name', 'field_label' => '汰改種類'],
            ['field_name' => 'longitude', 'field_label' => '經度'],
            ['field_name' => 'latitude', 'field_label' => '緯度'],
            ['field_name' => 'facility_kind', 'field_label' => '機型'],
            ['field_name' => 'numberofpassenger', 'field_label' => '人乘'],
            ['field_name' => 'weight', 'field_label' => '載重'],
            ['field_name' => 'numberofstop', 'field_label' => '樓停'],
            ['field_name' => 'numberoffloor', 'field_label' => '樓層'],
            ['field_name' => 'opentype', 'field_label' => '開門方式'],
            ['field_name' => 'speed', 'field_label' => '速度'],
            ['field_name' => 'site_manager', 'field_label' => '工地負責人'],            
            ['field_name' => 'area_no', 'field_label' => '案件分區'],
            ['field_name' => 'facility_area_no', 'field_label' => '作番分區'],
            ['field_name' => 'address', 'field_label' => '地址'],
            ['field_name' => 'surveyor', 'field_label' => '工進人員'],
            ['field_name' => 'warehouseid', 'field_label' => '工勘人員'],
            ['field_name' => 'salesid', 'field_label' => '營業員'],
            ['field_name' => 'site_survey_contact_verify', 'field_label' => '工勘狀態'],
            ['field_name' => 'site_survey_contact_verify_at', 'field_label' => '工勘確認日(上傳附件)'],
            ['field_name' => 'contract_arrival_date', 'field_label' => '合約交期(到工地)'],
            ['field_name' => 'prattford_order_date', 'field_label' => '下單日(普來特富)'],
            ['field_name' => 'shengguanok_status_file_upload_at', 'field_label' => '出貨確認單上傳日'],
            ['field_name' => 'estimated_shipping_schedule_date', 'field_label' => '預計到貨日(彰濱廠)'],
            ['field_name' => 'actual_tofactory_date', 'field_label' => '實際到貨日(彰濱廠)'],
            ['field_name' => 'real_contract_arrival_date', 'field_label' => '預計出貨日(到工地)'],
            ['field_name' => 'real_arrival_date', 'field_label' => '正式品出貨日(到工地)'],
            ['field_name' => 'install_team', 'field_label' => '自裝人員(安裝)'],
            ['field_name' => 'install_outsourcer', 'field_label' => '發包廠商(安裝)'],
            ['field_name' => 'install_outsourcer_date', 'field_label' => '發包日期(安裝)'],
            ['field_name' => 'estimate_install_start_date', 'field_label' => '預計開工日(安裝)'],
            ['field_name' => 'install_start_date', 'field_label' => '實際開工日(安裝)'],
            ['field_name' => 'install_end_date', 'field_label' => '實際完工日(安裝)'],
            ['field_name' => 'tryrun_team', 'field_label' => '自裝人員(試車)'],
            ['field_name' => 'tryrun_outsourcer', 'field_label' => '發包廠商(試車)'],
            ['field_name' => 'tryrun_outsourcer_date', 'field_label' => '發包日期(試車)'],
            ['field_name' => 'estimate_tryrun_start_date', 'field_label' => '預計開工日(試車)'],
            ['field_name' => 'tryrun_start_date', 'field_label' => '實際開工日(試車)'],
            ['field_name' => 'tryrun_end_date', 'field_label' => '實際完工日(試車)'],
            ['field_name' => 'install_qc_date', 'field_label' => '安裝完工QC日'],
            ['field_name' => 'install_end_qc_date', 'field_label' => '安裝完工QC合格日'],
            ['field_name' => 'qc_date', 'field_label' => '試車完工QC日'],
            ['field_name' => 'end_qc_date', 'field_label' => '試車竣工QC合格日'],
            ['field_name' => 'official_check_date', 'field_label' => '官檢日'],
            ['field_name' => 'delivery_date', 'field_label' => '移交日'],
            ['field_name' => 'facility_transfer_date', 'field_label' => '工收認列'],
            ['field_name' => 'facility_transfer_type', 'field_label' => '工收狀態'],            
            ['field_name' => 'siteConfirmation', 'field_label' => '工務確認中'],
            ['field_name' => 'repair_check_file', 'field_label' => '工事安裝缺失修改確認單'],
            ['field_name' => 'repair_tryrun_check_file', 'field_label' => '工事試車缺失修改確認單'],
            ['field_name' => 'installation_team_leader', 'field_label' => '安裝自裝人員(班長)'],
            ['field_name' => 'installation_team_member', 'field_label' => '安裝自裝人員(組員)'],
            ['field_name' => 'tryrun_team_leader', 'field_label' => '試車自裝人員(班長)'],
            ['field_name' => 'tryrun_team_member', 'field_label' => '試車自裝人員(組員)'],
            ['field_name' => 'warehouse_remark', 'field_label' => '工務確認項備註'],

        ]);

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wipwholestatus_field');
    }
};
