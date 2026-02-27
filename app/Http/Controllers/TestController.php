<?php

namespace App\Http\Controllers;

use App\Actions\Common\T8;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Actions\Common\Bpm;
use App\Actions\Common\OldWms;

//測試專用
class TestController extends Controller
{
    public function link(Request $request)
    {
        return view("partials.iframe", [
            'header' => false,
            'page' => $request->input('url'),
        ]);
    }

    public function old_test(){return view("partials.old_test");}
    
    

    /*1.行政管理****************************************************************************************/

//    public function admin_old1(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('forms-index.php'),]);}//常用表單
    public function admin_old2(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('sign/list.php'),]);}//待簽查詢
    public function admin_old3(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('board-index.php'),]);}//公告欄
    public function admin_old4(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('sign/list2.php'),]);}//期限管理(含個人待簽)
    public function admin_old5(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('account_auth-index.php'),]);}//權限管理(舊系統)
    public function admin_old6(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('menu-index.php'),]);}//選單管理(舊系統)
    public function admin_old7(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('toby/IT_demand.php'),]);}//資訊單需求統計
    public function admin_old8(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('account-index.php'),]);}//帳號管理(舊系統)
    public function admin_bpm1(){return redirect(Bpm::create('18c34be09930b0b3037b6934cbf9a345'));}//✏️資訊需求申請單
    public function admin_bpm2(){return redirect(Bpm::create('18fc394cad806f892abb88f441d9cb06'));}//✏️停工停梯通報
    public function admin_bpm3(){return redirect(Bpm::create('1978aa8afda25e2ce4b03a345e0b9ace'));}//✏️重要事項發佈(必讀)
    public function admin_bpm4(){return redirect(Bpm::create('192f9eac5c09a1aed170b8c4d6782fef'));}//✏️OT事項請協正
    public function admin_bpm5(){return redirect(Bpm::create('1946865647e54c8df6e48024bdaabfbe'));}//✏️OT事項請協(對PLTF)
    public function admin_bpm6(){return redirect(Bpm::create('19495cd7159fa92f7259a7b456d99ac7'));}//✏️會議記錄發布

    /*2.客戶管理****************************************************************************************/

    public function customer_old1(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mkt/dailySalesReport.php'),]);}//有望客戶日報(營業)
    public function customer_old2(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mkt/dailyContractReport.php'),]);}//有望客戶日報(契約)
    public function customer_old3(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('crm/hopeCustomerIndex.php'),]);}//有望客戶(新梯/汰改)
    public function customer_old4(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('crm/hopeContractCustomerIndex.php'),]);}//有望客戶(契約)
    public function customer_old5(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('ekp_spec_main/ekp_spec_main.php'),]);}//規格調查(新梯)
    public function customer_old6(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mkt/specsurvey_renovate-index.php'),]);}//規格調查(汰改)
    public function customer_old7(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mkt/pricereviewIndex.php'),]);}//價格審查(新梯)
    public function customer_old8(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mkt/pricereview_renovateIndex.php'),]);}//價格審查(汰改)
    public function customer_old9(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('cont/pricereviewIndex.php'),]);}//價格審查(契約)
    public function customer_old10(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mkt/pricereviewM1BIndex.php'),]);}//價格審查(保養員M1)
    public function customer_old11(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mkt/price_normal-index.php'),]);}//價格查詢(電梯標準價)
    public function customer_old12(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mkt/price_option-select.php'),]);}//價格查詢(OPTION)
    public function customer_old13(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mkt/price_install-index.php'),]);}//價格查詢(安裝發布)
    public function customer_old14(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('cont/display_excel.php'),]);}//價格查詢(保養牌價)
    public function customer_old15(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('cont/import_maintain_price_mi.php'),]);}//保養牌價MI維護
    public function customer_old16(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mireport/0923report.php'),]);}//MI模擬試算
    public function customer_old17(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('customer_service/index.php'),]);}//客服系統
    public function customer_bpm1(){return redirect(Bpm::create('18dcaea254fe4631a6986dd42739b534'));}//✏️營業開發營銷日報表
    public function customer_bpm2(){return redirect(Bpm::create('18d76d1c4f14dcbfe83599a40b2a1240'));}//✏️契約開發營銷日報表
    public function customer_bpm3(){return redirect(Bpm::create('18ec08bddafd0292316438e475a9fb4a'));}//✏️規格調查
    public function customer_bpm4(){return redirect(Bpm::create('18ec76c4582d90879cad99a41a5bbcc5'));}//✏️規格調查訂正
    public function customer_bpm5(){return redirect(Bpm::create('18c24085472cfe27145f6bf4182b7e32'));}//✏️計劃圖申請
    public function customer_bpm6(){return redirect(Bpm::create('18c246c199a102019fa1f9840b78a195'));}//✏️效果圖申請
    public function customer_bpm7(){return redirect(Bpm::create('18caf88e74f25b3951ea4bf4daaae7e2'));}//✏️證明書申請單
    public function customer_bpm8(){return redirect(Bpm::create('197573d6d0534d993210c1741a58da7c'));}//✏️契約DM廣告申請

    /*3.營業管理****************************************************************************************/

    public function sales_old1(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('contract-manage/contract_n-index.php'),]);}//合約管理(新梯)
    public function sales_old2(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('contract-manage/contract_t-index.php'),]);}//合約管理(汰改)
    public function sales_old3(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('contract_append/contract_append.php'),]);}//合約管理(追加減)
    public function sales_old4(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mireport/vue/pricereview/index.php'),]);}//在途合約清單查詢
    public function sales_old5(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('platform/orderbill-amount.php'),]);}//作番設備價報價損益表
    public function sales_old6(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('sale_quotation/index.php'),]);}//電梯除外工程報價單
    public function sales_bpm1(){return redirect(Bpm::create('196ec6ef16134f84dc83c0b485dacfc3'));}//✏️詢價單(對普來特富)

    /*4.業務管理****************************************************************************************/

    public function business_old1(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('contract/contract-newelevator-input.php'),]);} //合約簽回(新梯)
    public function business_old2(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('contract/contract-renovate-input.php'),]);} //合約簽回(汰改)
    public function business_old3(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('contract/contract-input.php'),]);} //合約簽回(保養)
    public function business_old4(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('contract/contract-maintanceMerge-input.php'),]);} //合約簽回(保養併購)

    /*5.生產管理****************************************************************************************/

    public function plant_old1(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('parts_planning/parts_planning_list.php'),]);}//部品計畫表
    public function plant_old2(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('estimated_shipping_date_report.php'),]);}//出貨地區明細
    public function plant_old3(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('speed_and_weight_report.php'),]);}//速度及載重報表
    public function plant_old4(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('wipwhole-wipwholestatus-batch-update.php'),]);}//批次更改出貨日
    public function plant_old5(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('wipwhole-wipwholestatus-batch2-update.php'),]);}//批次更改日期

    /*6.工務管理****************************************************************************************/

    public function works_old1(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('warehouse/warehouse_report.php'),]);}//工務日報
    public function works_old2(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('warehouse/facility_install_tryrun_history.php'),]);}//工務日報異常
    public function works_old3(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('warehouse/facility_warehouse_report.php'),]);}//工務日報(依作番)
    public function works_old4(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('ship_run_chart.php'),]);}//出貨完工推移表
    public function works_old5(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('wipwhole-wipinstallstatus-index.php'),]);}//工程進度統計
    public function works_old6(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('delivery_kpi.php'),]);}//指標與實績
    public function works_old7(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('work_purchase/list.php'),]);}//安裝報價單(工購單)
    public function works_bpm1(){return redirect(Bpm::create('191b1508f8f1382289f2b174f2085f18'));}//✏️QC檢查申請
    public function works_bpm2(){return redirect(Bpm::create('190c4f4afa27ad245874cc74213901a2'));}//✏️修理報價單
    public function works_bpm3(){return redirect(Bpm::create('199f0d03f4c961dc64a68c448508c27f'));}//✏️安裝發包合約
    public function works_bpm4(){return redirect(Bpm::create('18fb94b2ae0ff32deaca7f64acaa1448'));}//✏️業務協調聯絡單
    public function works_bpm5(){return redirect(Bpm::create('18fec369f524bb4251f0f964f10b06f9'));}//✏️除外工程申請單
    public function works_bpm6(){return redirect(Bpm::create('18f7ac7ccf1853691846d2548688561a'));}//✏️工勘工進日報表
    public function works_bpm7(){return redirect(Bpm::create('18fb82cefcfa980b663235a4512b9b58'));}//✏️專案支援工作日報表
    public function works_bpm8(){return redirect(Bpm::create('1912570a1f66842ff3d1fd345a29c10d'));}//✏️工務材料購買申請單

    /*7.維保作業****************************************************************************************/

    public function maintenance_old1(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('maintenance_quotation/quotation_list.php'),]);}//維保報價單
    public function maintenance_old2(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('maintenance_personnel_tool_requisition/tool_list.php'),]);}//維保人員班工具領用表
    public function maintenance_old3(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('license/list.php'),]);}//許可證
    public function maintenance_old4(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('maintenance_quotation/purchase_price_list.php'),]);}//估價工程牌價
    public function maintenance_old5(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('schedule/index.php'),]);}//保養人員台數統計

    /*8.維保品質****************************************************************************************/

    public function reliability_old1(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('maintenance_quotation/quotation_list.php'),]);}//維保報價單
    public function reliability_old2(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('sanlien/receive_sanlien_index.php'),]);}//三聯地震訊息
    public function reliability_old3(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('fix_contract_payment_status.php'),]);}//修理履歷
    public function reliability_old4(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('schedule_star-index.php'),]);}//保養評價統計

    /*9.工廠品質 ****************************************************************************************/

    public function qafab_old1(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('project_countermeasures/project_list.php'),]);} //專案對策
    public function qafab_old2(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('ngfeedback/index.php'),]);} //品質不良單
    public function qafab_old3(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('schedule_check-index.php'),]);} //工務品保檢查
    public function qafab_old4(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('maintenance_inspection_form/index.php'),]);} //品保保養檢查報表
    public function qafab_old5(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('schedule_star-index.php'),]);} //客戶評價統計(保養)
    public function qafab_old6(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('ekp_qa_inspection_report/index.php'),]);} //配合協會竣檢報表
    public function qafab_old7(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('ekp_qa_support_daily_report/index.php'),]);} //品保專案支援日報表
    public function qafab_old8(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('customer_service/maintenace_fault_statistics.php'),]);} //維修故障登記表
    public function qafab_bpm1(){return redirect(Bpm::create('193d89e8516081bb65fe52d4d6ba9073'));}//✏️品質事項發佈
    public function qafab_bpm2(){return redirect(Bpm::create('193b95d9036647e414340bb4c85bc5f5'));}//✏️品質異常處理單
    public function qafab_bpm3(){return redirect(Bpm::create('198310d3f7453b66133db7d4e719add3'));}//✏️品保專案支援日報表
    public function qafab_bpm4(){return redirect(Bpm::create('1943a11611e8ee30cef61174857b1c6e'));}//✏️現場異狀申請處理單
    public function qafab_bpm5(){return redirect(Bpm::create('194f3f1463cf303e237d7634f299c36b'));}//✏️產品設變發佈
    public function qafab_bpm6(){return redirect(Bpm::create('198bcc6f9a47e17d1175d9d4449aff17'));}//✏️配合協會竣檢登記表

    /*10.人力資源****************************************************************************************/

    public function hr_old01(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('inv/salesman_bonus_data_input.php'),]);}//營銷與契約獎金計算
    public function hr_old02(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('inv/salesman_bonus_data_cal.php'),]);}//獎金查詢
    public function hr_old03(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('bonus/maintainance_bonus.php'),]);}//獎金統計(保養契約)
    public function hr_old04(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('bonus/new_bonus.php'),]);}//獎金統計(新梯)
    public function hr_old05(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('bonus/renovate_bnous.php'),]);}//獎金統計(汰改)
    public function hr_old06(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('bonus/repaire_bonus.php'),]);}//獎金統計(維修)
    public function hr_old07(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('contract-manage/maintain_allowance_index.php'),]);}//獎金統計(保養津貼)
    public function hr_old08(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('KPIcheck/index.php'),]);}//績效考核作業
    public function hr_old09(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('employee_work_log/ewl_index.php'),]);}//人員工作日誌查閱表
    public function hr_old10(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('employee_work_log/ewl_index_all.php'),]);}//人員工作日誌查閱表(人資用)
    public function hr_old11(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('employee_work_log/ewl_fetch.php'),]);}//間接人員工作日誌(期間)
    public function hr_old12(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('installationRecord/work_hour_all_data_v2.php'),]);}//獎金統計(安裝津貼)
    public function hr_old13(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('installationRecord/facility_work_bonus.php'),]);}//工事獎金計算
    public function hr_old14(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('installationRecord/work_hour_all_data_v2_forEmployee.php'),]);}//工事獎金(員工)
    public function hr_old15(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('installationRecord/work_hour_all_data_v2.php'),]);}//工事獎金(主管)
    public function hr_bpm1(){return redirect(Bpm::create('19495eb757c9b97c2d96db74ee88d36b'));}//✏️人員工作日誌

    /*11.財務管理****************************************************************************************/

    public function finance_old01(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('receivable-index.php'),]);} //❌收款明細(A),receivable-index.php
    public function finance_old02(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('cost_control/list.php'),]);} //❌費用管制,cost_control/list.php
    public function finance_old03(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('inv/ec_purchase_order.php'),]);} //❌開票(請款單)資料上傳,inv/ec_purchase_order.php
    public function finance_old04(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('inv/batch_invoice_export.php'),]);} //❌發票匯入檔下載,inv/batch_invoice_export.php
    public function finance_old05(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('inv/data_collection_merge_export.php'),]);} //❌請款單匯入檔下載,inv/data_collection_merge_export.php
    public function finance_old06(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('inv/paid_customer_detail.php'),]);} //❌已收款對帳作業,inv/paid_customer_detail.php
    public function finance_old07(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('rib01-index.php'),]);} //❌費用報銷單(員工代墊),rib01-index.php
    public function finance_old08(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('account-receivable-new-search.php'),]);} //❌應收帳款(新梯),account-receivable-new-search.php
    public function finance_old09(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('account-receivable-renovate-search.php'),]);} //❌應收帳款(汰改),account-receivable-renovate-search.php
    public function finance_old10(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('account-receivable-maintainance-search.php'),]);} //❌應收帳款(保養),account-receivable-maintainance-search.php
    public function finance_old11(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('account-receivable-repair-search.php'),]);} //❌應收帳款(零件/修理),account-receivable-repair-search.php
    public function finance_old12(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('in-service_maintenance_count.php'),]);} //❌在保台數統計,in-service_maintenance_count.php
    public function finance_old13(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('undefined-receivables-index.php'),]);} //❌未明款項,undefined-receivables-index.php
    public function finance_old14(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mkt/salesOrderDetail.php'),]);} //❌作番設備安裝與發包價格明細,mkt/salesOrderDetail.php
    public function finance_old15(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('invoice-search.php'),]);} //❌發票系統,invoice-search.php
    public function finance_old16(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('payment_order/index.php'),]);} //❌應收帳款核銷,payment_order/index.php
    public function finance_old17(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('cost_analysis/list.php'),]);} //❌安裝成本分析,cost_analysis/list.php
    public function finance_old18(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('accounts_receivable_approval_system/accounts_receivable_approval_form_system_index.php'),]);} //❌應催收賬款審批表,accounts_receivable_approval_system/accounts_receivable_approval_form_system_index.php
    public function finance_old19(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('installationRecord/transfer_date_report.php'),]);} //❌自裝台數統計,installationRecord/transfer_date_report.php
    public function finance_old20(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('installationRecord/searchTransferDate.php'),]);} //❌大日盛移交資料,installationRecord/searchTransferDate.php
    public function finance_old21(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('installationRecord/aunReport.php'),]);} //❌工務日報(會計用)installationRecord/aunReport.php
    public function finance_bpm1(){return redirect(Bpm::create('18c76d66c9e40547a45c08a448ba8177'));}//✏️公司簽呈單
    public function finance_bpm2(){return redirect(Bpm::create('197699871fbbd2feddfea204974b7b07'));}//✏️履約保證票據申請

    /*12.採購庫存****************************************************************************************/

    public function procurement_old1(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('purchase_requisition/list.php'),]);} //請購單
    public function procurement_old2(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('receipt_application/list.php'),]);} //收貨申請單
    public function procurement_old3(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('qc_list/search_material.php'),]);} //庫存查詢
    public function procurement_old4(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('qc_list/OtherStockOut_initial.php'),]);} //領料單清單
    public function procurement_old5(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('qc_list/adjustrequisition.php'),]);} //調撥單清單
    public function procurement_old6(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('qc_list/search_assets.php'),]);} //固資查詢
    public function procurement_old7(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('Inquiry/Inquiry.php'),]);} //詢價列表查詢
    public function procurement_old8(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('qc_list/OtherStockIn.php'),]);} //其他入庫單清單
    public function procurement_bpm1(){return redirect(Bpm::create('18ebbd03c42692c98325702490aa3369'));}//✏️供應商申請
    public function procurement_bpm2(){return redirect(Bpm::create('18f573246635c25b713f0294f61b1fad'));}//✏️領料單
    public function procurement_bpm3(){return redirect(Bpm::create('1936c9cfc2e09826f32e7c64305a666d'));}//✏️其他入庫單(退庫單)
    public function procurement_bpm4(){return redirect(Bpm::create('193b45b8ca35929d66219014b828a55f'));}//✏️調撥申請單
    public function procurement_bpm5(){return redirect(Bpm::create('1958d42aa26d59ae028589f46c5a25d8'));}//✏️詢價議價申請單

    /*13.營運月報****************************************************************************************/

    //營運月報
    public function report_old01(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mireport/31.php'),]);} //❌自裝隊裝後交車損益分析
    public function report_old02(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('consultant-report/income-category-statistics.php'),]);} //❌產品別收入分類統計表
    public function report_old03(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('consultant-report/product-profit-analysis.php'),]);} //❌產品別利潤分析表
    public function report_old04(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('consultant-report/collection-rate.php'),]);} //❌收款率統計表
    public function report_old05(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('consultant-report/aging-analysis.php'),]);} //❌帳齡分析表
    public function report_old06(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('monthly-report-hr/employee.php'),]);} //❌人員統計表
    public function report_old07(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('monthly-report-hr/employee_out.php'),]);} //❌離職率分析表
    public function report_old08(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('monthly-report-hr/kpi.php'),]);} //❌考核分配表
    public function report_old09(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('monthly-report-hr/employee_attendance.php'),]);} //❌出勤率分析表
    public function report_old10(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mireport/boss_report_c.php'),]);} //❌受訂價審合約預計利潤月份統計
    public function report_old11(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mireport/15.php'),]);} //❌新梯受訂台數分析表
    public function report_old12(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mireport/16.php'),]);} //❌新梯受訂台數結餘表
    public function report_old13(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mireport/17.php'),]);} //❌新梯價審台數分析表
    public function report_old14(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mireport/18_copy_from_15.php'),]);} //❌汰改受訂台數分析表
    public function report_old15(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mireport/19.php'),]);} //❌汰改受訂台數結餘表
    public function report_old16(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mireport/20.php'),]);} //❌汰改價審台數分析表
    public function report_old17(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('ekp_construct_outsource_main/ekp_construct_outsource_main2.php'),]);} //❌安裝(試車)發包損益表
    public function report_old18(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mireport/boss_report_d.php'),]);} //❌價審合約利潤月份統計_免費M1
    public function report_old19(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mireport/22_250909.php'),]);} //❌受訂台數制單已開結餘表
    public function report_old20(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mireport/24.php'),]);} //❌在裝台數統計表
    public function report_old21(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('installationRecord/optimizationTable.php'),]);} //❌安裝(試車)效能試算表
    public function report_old22(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('consultant-report/service-maintenance-wms.php'),]);} //❌保養台數統計表
    public function report_old23(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('mireport/26.php'),]);} //❌人均保養台數分析表
    public function report_old24(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('customer_service/index_area_fault_facility.php'),]);} //❌故障率統計表
    public function report_old25(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('customer_service/index_fault_code.php'),]);} //❌電梯故障碼(原因)統計表
    public function report_old26(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('customer_service/index_complaint.php'),]);} //❌客訴分析統計表
    public function report_old27(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('qc_list/qccheck1.php'),]);} //QC檢查分析表

    /*14.戰情室****************************************************************************************/

    public function analytics_old1(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('../phb/map/tw.html'),]);} //分佈圖(展)
    public function analytics_old2(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('../phb/analysis.php'),]);} //大數據(展)
    public function analytics_old3(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('../phb/analysis_real.php'),]);} //大數據(實)

    /*14.外示系統****************************************************************************************/

    public function external_old1(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('expression-index.php'),]);}//外示作業
    public function external_old2(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('bargain-index.php'),]);}//庶務詢價比價
    public function external_old3(){return view("partials.iframe", ['page' => OldWms::get_link_iframe('ngfeedback/index_ForPT.php'),]);}//品質不良單

    /*****************************************************************************************/

    //撈汰改合約入力超過30天未上傳工勘資料 (Zeke 2025-09-18)
    public function siteSurvey30()
    {
        //先取得所有入力超過30天的汰改合約作番
        $dbWMS = DB::connection('wms_old');
        $wip = $dbWMS->table('wipwholestatus as a')
            ->leftJoin('wipwholestatus_contract as b', 'b.contract_no', '=', 'a.contractno')
            ->select('a.id', 'a.contractno', 'a.facilityno', 'a.contract_type', 'a.status', 'b.created_at', 'a.facility_area_no')
            ->where('a.status', 1)
            ->where('a.contract_type', 'B')
            ->where('b.created_at', '<', now()->subDays(30)->toDateString())
            ->get();
        $facilitys = $wip->pluck('facilityno')->toArray();
        //ddd($wip);

        //再去BPM撈已上傳工勘資料的作番
        $dbBPM = DB::connection('bpm');
        $rows = $dbBPM->table('ekp_site_survey_contact_file')
            ->select([
                'fd_zuoFan',
            ])
            ->whereIn('fd_zuoFan', $facilitys)
            ->get();
        $hasUpload = array_unique($rows->pluck('fd_zuoFan')->toArray());
        //ddd($hasUpload);

        $wip = $dbWMS->table('wipwholestatus as a')
            ->leftJoin('wipwholestatus_contract as b', 'b.contract_no', '=', 'a.contractno')
            ->leftJoin('area as c', 'c.area_no', '=', 'a.facility_area_no')
            ->select('a.facilityno','c.area_name','b.created_at')
            ->where('a.status', 1)
            ->where('a.contract_type', 'B')
            ->where('b.created_at', '<', now()->subDays(30)->toDateString())
            ->whereNotIn('a.facilityno', $hasUpload)
            ->orderBy('c.area_order', 'asc')
            ->get();
        //ddd($wip);

        $areaCount = [];
        foreach ($wip as $row) {
            $areaCount[$row->area_name] = ($areaCount[$row->area_name] ?? 0) + 1;
        }

        echo '<table border="1"><tr><th>地區</th><th>數量</th></tr>';
        foreach ($areaCount as $area => $count) {
            echo "<tr><td>{$area}</td><td>{$count}</td></tr>";
        }
        echo '</table>';

        echo '<table border="1"><tr><th>作番</th><th>地區</th><th>入力時間</th></tr>';
        foreach ($wip as $row) {
            echo "<tr><td>{$row->facilityno}</td><td>{$row->area_name}</td><td>{$row->created_at}</td></tr>";
        }
        echo '</table>';
        exit;
    }


    //啟動所有尚未啟動流程的汰改日誌 (Zeke 2024-06-20)
    public function startMissingInstallLogFlows()
    {
        /* $originalUserId = Auth::id();
        $logs = \App\Models\InstallDailyLog::whereNull('approval_requests_id')->get();
        //ddd($logs);
        foreach ($logs as $log) {
            // 依照 log 的 created_by 設定 Auth user
            Auth::loginUsingId($log->created_by);

            $subject = "裝試機汰改日誌：" . Auth::user()->name . " {$log->apply_date}";
            //echo $subject."<br>";
            $request = \App\Actions\Common\Flow::Start('InstallDailyLog', $log, $subject);
        }
        Auth::loginUsingId($originalUserId);

        return response()->json(['success' => true, 'message' => '流程已全部啟動']); */
    }


    public function daily_log_wip_id()
    {
        //$this->info("開始處理 {$total} 筆資料...");

        //$processed = 0;
        $updated = 0;
        try {
            $data = \App\Models\InstallDailyLogDetail::query()
                ->whereNull('wip_id')
                ->get();
            foreach ($data as $item) {
                $wip = \App\Models\WMS\Wipwholestatus::select('id')
                    ->where('facilityno', $item->facility_no)
                    ->where('status', 1)
                    ->first();
                if ($wip) {
                    \App\Models\InstallDailyLogDetail::where('id', $item->id)->update(['wip_id' => $wip->id]);
                    //$item->update(['wip_id' => $wip->id]);
                    //$updated++;
                }
                //$processed++;
            }
        } catch (\Exception $e) {
            $this->error("錯誤: " . $e->getMessage());
        }
    }


    public function testUser()
    {
        $users = \App\Models\User::get();
        ddd($users);

    }

    public function apiTest(Request $request, $id)
    {
        $status = $request->input('status');
        $approver_name = $request->input('approver_name');
        \Illuminate\Support\Facades\Mail::raw("這是一封測試信件，請勿回覆。{$id} {$status} {$approver_name} .....", function ($message) {
            $message->to('d780924@gmail.com', 'Zeke')
                    ->subject('測試信件 - ' . date('Y-m-d H:i:s'));
        });
        return response()->json([
            'success' => true,
            'message' => "API 已執行",
        ]);
    }
    public function T8Auth()
    {
        return(T8::get_Auth());
    }

    public function testMail()
    {
        //測試寄信
        /* \Illuminate\Support\Facades\Mail::raw('這是一封測試信件，請勿回覆。', function ($message) {
            $message->to('zeke@masada.com.tw', 'Zeke')
                    ->subject('測試信件 - ' . date('Y-m-d H:i:s'));
        }); */
        \Illuminate\Support\Facades\Mail::raw('這是一封測試信件，請勿回覆。', function ($message) {
            $message->to('d780924@gmail.com', 'Zeke')
                    ->subject('測試信件 - ' . date('Y-m-d H:i:s'));
        });
        echo "Mail sent. d780924@gmail.com";
        exit;
    }


    public function get_user(Request $request)
    {
        $id = $request->input('id');
        $dbT8 = DB::connection('t8_online');
        $data = $dbT8->table('comPerson as a')
            ->leftJoin('comGroupPerson as b', 'b.PersonId', '=', 'a.PersonId')
            ->where('a.PersonId', $id)
            ->get();


        ddd($data);

    }
}
