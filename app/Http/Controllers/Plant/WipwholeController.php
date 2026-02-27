<?php
/*
    作番大日程
    @author Zeke
    @date 2025-07-20
*/

namespace App\Http\Controllers\Plant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\URL;
use Vinkla\Hashids\Facades\Hashids;
use Spatie\Permission\Models\Role;
use App\Enums\WipwholeEnum;
use App\Enums\Area;
use App\Actions\Common\Table;
use App\Actions\Common\OldWms;
use App\Actions\Common\Users;
use App\Actions\Common\Wipwhole;
use App\Actions\Common\Bpm;
use App\Models\WMS\Wipwholestatus;
use App\Models\InstallDailyTeam;
use App\Models\WipwholestatusChanges;
//use App\Models\WipwholestatusSiteConfirmation;
use App\Models\Files;
use App\Models\User;
use App\Exports\TableExport;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\WMS\Schedule;

class WipwholeController extends Controller implements HasMiddleware
{

    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.5001.view',    only: ['index']),
            new Middleware('permission:menu.5001.create',  only: ['create', 'store']),
            new Middleware('permission:menu.5001.edit',    only: ['edit', 'update']),
            new Middleware('permission:menu.5001.delete',  only: ['destroy']),
        ];
    }

    //列表
    public function index()
    {
        return view("partials.table", [
            'title' => '作番大日程', //
            'main' => 'plant',
            'sub' => 'wipwhole',
            'filter' => ['visibility','header','excel','advance'],
            'date' => true,//日期
            'dateOption' => [
                'contract_date'=>'合約入力日',
                'contract_arrival_date'=>'合約交期(到工地)',
                'prattford_order_date'=>'下單日(普來特富)',
                'shengguanok_status_file_upload_at'=>'出貨確認單上傳日',
                'production_notice_date'=>'排產通知日',
                'pre_production_date'=>'上海投產日',
                'shipping_date'=>'上海裝櫃日',
                'estimated_departure_date'=>'海運開船日',
                'estimated_shipping_schedule_date'=>'預計到貨日(彰濱廠)',
                'actual_tofactory_date'=>'實際到貨日(彰濱廠)',
                'real_contract_arrival_date'=>'預計出貨日(到工地)',
                'real_arrival_date'=>'正式品出貨日(到工地)',
                'tmp_delivery_date'=>'臨時品出貨日(到工地)',
                'install_outsourcer_date'=>'發包日期(安裝)',
                'estimate_install_start_date'=>'預計開工日(安裝)',
                'install_start_date'=>'實際開工日(安裝)',
                'install_end_date'=>'實際完工日(安裝)',
                'tryrun_outsourcer_date'=>'發包日期(試車)',
                'estimate_tryrun_start_date'=>'預計開工日(試車)',
                'tryrun_start_date'=>'實際開工日(試車)',
                'tryrun_end_date'=>'實際完工日(試車)',
                'install_qc_date'=>'安裝完工QC日',
                'install_end_qc_date'=>'安裝完工QC合格日',
                'qc_date'=>'試車完工QC日',
                'end_qc_date'=>'試車完工QC合格日',
                'official_check_date'=>'官檢日',
                'delivery_date'=>'移交日',
            ],
            'dataType' => ['A'=>'新梯', 'All'=>'全部', 'B'=>'汰改'],//資料類型
            'border' => true,//邊框
            'strip' => true,//斑馬紋
            'ht2' => true,//兩行
            'toolbars' => 'pages/plant/wipwhole/wipwhole-toolbar',
            'advance' => 'pages/plant/wipwhole/wipwhole-advance',
            'data' => [
                'new_link' => OldWms::get_link('wipwhole-rec-invoice-edit.php') . '&id=', //舊網址連結
                'mod_link' => OldWms::get_link('wipwhole-renovate-rec-invoice-edit.php') . '&id=', //舊網址連結
            ]
        ]);
    }

    //列表資料
    public function data(Request $request)
    {
        [$start, $end] = Table::getRange($request);
        $excel = $request->input('excel', 0);
        $field = $request->input('field', 'real_contract_arrival_date'); //預計出貨日(到工地)
        if ($field === 'contract_date') {
            $field = 'k.created_at';
        }elseif ($field === 'production_notice_date') {
            $field = 'g.created_at';
        }
        $type = $request->input('type', 'ALL'); //資料類型 A新梯, B汰改, All全部
        $user = Auth::user();
        $userArea = Auth::user()->areas->pluck('area_no')->toArray();
        $dbWMS = DB::connection('wms_old');
        $dataQuery = $dbWMS->table('wipwholestatus as a')
            ->select(
                'a.id', //大日程id
                DB::raw("
                    CASE
                        WHEN a.contract_type = 'A' THEN '新梯'
                        WHEN a.contract_type = 'B' THEN '汰改'
                        ELSE ''
                    END as contractno_type
                "), //A新梯, B汰改
                'a.contract_type',
                'a.contractno', //合約號
                'a.facilityno', //作番號
                //'h.renovate_name', //汰改種類
                DB::raw("
                    CASE
                        WHEN ex.is_free = 1 THEN 'M1F'
                        WHEN ex.M1H = 1 THEN 'M1H'
                        ELSE h.renovate_name
                    END as renovate_name
                "),//汰改種類
                DB::raw('CONCAT(a.facility_kind,"-", a.numberofpassenger,"-", a.weight,"-", a.numberofstop,"/", a.numberoffloor,"-", a.opentype, a.speed) as spec'), //規格
                'a.custom', //客戶
                'a.facility_temp_no', //號機
                'b.area_short as area', //案件分區
                'c.area_short as facility_area', //作番分區
                //'a.address', //合約地址
                //'a.real_address', //工地地址
                DB::raw('IF(a.real_address = "" OR a.real_address IS NULL, a.address, a.real_address) as address'), //如果工地地址不存在則用地址
                'd.name as sales', //營業人員
                'e.name as warehouse', //工勘人員
                'j.name as surveyor', //工事組長
                'a.site_survey_contact_verify', //工勘確認
                DB::raw("DATE_FORMAT(a.site_survey_contact_verify_at,'%Y-%m-%d') as site_survey_contact_verify_at"),  //工勘確認日
                DB::raw("DATE_FORMAT(ex.site_survey_file_at,'%Y-%m-%d') as site_survey_file_at"),  //工勘資料上傳日
                DB::raw("DATE_FORMAT(k.created_at,'%Y-%m-%d') as contract_date"),//合約入力日
                'k.created_name as contract_creator',//合約入力人員
                'a.contract_arrival_date', //合約到貨日
                DB::raw("DATE_FORMAT(g.creat_at,'%Y-%m-%d') as production_notice_date"), //排產通知日
                'a.prattford_order_date', //下單日(普萊特富)
                'f.pre_production_date', //上海投產日
                'f.shipping_date', //上海裝櫃日
                'f.estimated_departure_date', //海運開船日
                'a.estimated_shipping_schedule_date', //預計到廠日(彰濱廠)
                'a.actual_tofactory_date', //實際到貨日(彰濱廠)
                'a.real_contract_arrival_date', //預計出貨日
                //DB::raw("UNIX_TIMESTAMP(real_contract_arrival_date) as _ts"),
                //DB::raw("DATE_FORMAT(real_contract_arrival_date,'%Y%m') as _ym"),
                'a.real_arrival_date', //正式品出貨日(到工地)
                'ex.tmp_delivery_date',//臨時品出貨日(到工地)
                DB::raw("DATE_FORMAT(a.shengguanok_status_file_upload_at,'%Y-%m-%d') as shengguanok_status_file_upload_at"), //出貨確認單上傳時間
                DB::raw('j.install_team'),
                DB::raw('j.tryrun_team'),
                //DB::raw("(CASE WHEN j.work_type = 1 THEN j.teams END) as install_team"), //安裝自裝人員
                //DB::raw("(CASE WHEN j.work_type = 2 THEN j.teams END) as tryrun_team"), //試車自裝人員
                //DB::raw("GROUP_CONCAT(CASE WHEN p.work_type = 1 THEN u.name END) as install_team"), //安裝自裝人員
                'a.install_outsourcer', //發包廠商(安裝)
                'a.tryrun_outsourcer', //發包廠商(試車)
                'a.install_outsourcer_date', //發包日期(安裝)
                'a.tryrun_outsourcer_date', //發包日期(試車)
                'a.estimate_install_start_date', //預計安裝開工日
                'a.estimate_tryrun_start_date', //預計試車開工日
                'a.install_start_date', //實際安裝開工日
                'a.tryrun_start_date', //實際試車開工日
                'a.install_end_date', //實際安裝完工日
                'a.tryrun_end_date', //實際試車完工日
                'i.install_qc_date', //安裝完工QC日
                'i.install_end_qc_date', //安裝竣工QC合格日
                'a.qc_date', //試車完工QC日
                'a.end_qc_date', //試車竣工QC合格日
                'a.official_check_date', //官檢日
                'a.delivery_date', //移交日
                'a.facility_transfer_date', //工收認列
                //'ex.is_free',
                DB::raw("
                    CASE
                        WHEN a.facility_transfer_type = 'O' THEN '官檢'
                        WHEN a.facility_transfer_type = 'T' THEN '移交'
                        WHEN a.facility_transfer_type = 'S' THEN '保管'
                        ELSE ''
                    END as facility_transfer_type
                "), //工收狀態
                'a.building_heigh_verify',
                'a.sales_spec_verify',
                'a.customer_planning_verify',
                'a.customer_color_verify',
                'a.customer_style_verify',
                'a.site_survey_contact_form_verify',
                'a.desin_spec_verify',
                'a.desin_planning_verify',
                'a.desin_color_verify',
                'a.desin_style_verify',
                'a.desin_leader_verify',
                'a.shengguanok_status',
                'a.prattford_order_date_verify',
                'a.estimated_shipping_date_verify',
                'a.estimated_shipping_schedule_date_verify',
                'a.goods_type',
                'a.taiwan_goods_type',
                'a.arrival_date_verify',
                DB::raw("
                    CASE
                        WHEN ar.real_amount IS NULL OR ar.real_amount = '' OR ar.real_amount = 0 THEN '尚無實收金額'
                        WHEN ar.received_budget AND ar.received_budget != 0 THEN '訂金已收齊'
                        ELSE CONCAT(ar.received_budget, '/', ar.real_amount)
                    END as real_amount
                "), //收款狀況
                DB::raw("
                    CASE
                        WHEN (
                            pm.penalty IS NOT NULL
                            AND pm.penalty <> ''
                            AND pm.penalty <> '0'
                            AND pm.penalty <> 0
                        ) OR (
                            sb.penalty IS NOT NULL
                            AND sb.penalty <> ''
                            AND sb.penalty <> '0'
                            AND sb.penalty <> 0
                        )
                        THEN '是'
                        ELSE '否'
                    END AS penalty
                "), //罰則
            )
            ->leftJoin('wipwholestatus_extra as ex', 'ex.wip_id', '=', 'a.id')
            ->leftJoin('area as b', 'b.area_no', '=', 'a.area_no')
            ->leftJoin('area as c', 'c.area_no', '=', 'a.facility_area_no')
            ->leftJoin('account as d', 'd.accountid', '=', 'a.salesid')
            ->leftJoin('account as e', 'e.accountid', '=', 'a.warehouseid')
            ->leftJoin('account as j', 'j.accountid', '=', 'ex.surveyor')
            ->leftJoin('pltf_shipment_data as f', 'f.mfg_no', '=', 'a.facilityno')
            ->leftJoin('renovate_type as h', 'h.renovate_type', '=', 'a.renovate_type')
            ->leftJoin('wip_pinzheng_file as i', 'i.wip_id', '=', 'a.id')
            ->leftJoin('wipwholestatus_contract as k', 'k.contract_no', '=', 'a.contractno')
            ->leftJoin(DB::raw("
                (
                    SELECT wip_id,
                        GROUP_CONCAT(CASE WHEN work_type = 1 THEN teams END) AS install_team,
                        GROUP_CONCAT(CASE WHEN work_type = 2 THEN teams END) AS tryrun_team
                    FROM tmp_install_daily_team
                    GROUP BY wip_id
                ) j
            "), 'j.wip_id', '=', 'a.id')
            //->leftJoin('tmp_install_daily_team as j', 'j.wip_id', '=', 'a.id')
            /* ->leftJoin('install_daily_team as j', 'j.wip_id', '=', 'a.id')
            ->leftJoin('users as u', 'u.id', '=', 'j.user_id') */
            ->leftJoin(DB::raw("
                (
                    SELECT creat_at, e_id
                    FROM expression_confirm ec
                    WHERE ec.id IN (
                        SELECT MAX(id)
                        FROM expression_confirm
                        GROUP BY e_id
                    )
                ) as g
            "), 'g.e_id', '=', 'a.id')
            ->leftJoin(DB::raw("
                    (
                        SELECT t.contract_no, t.facility_no, t.real_amount, t.received_budget
                        FROM account_receivable t
                        JOIN (
                            SELECT contract_no, facility_no, MAX(account_receivable_id) as max_id
                            FROM account_receivable
                            WHERE stage = '100' AND state = '1'
                            GROUP BY contract_no, facility_no
                        ) latest
                        ON t.contract_no = latest.contract_no
                        AND t.facility_no = latest.facility_no
                        AND t.account_receivable_id = latest.max_id
                    ) ar
                "), function ($join) {
                    $join->on('a.contractno', '=', 'ar.contract_no')
                        ->on('a.facilityno', '=', 'ar.facility_no');
            })
            //pricereview_main 取最新一筆 penalty (罰則判斷用)
            ->leftJoin(DB::raw("
                        (
                            SELECT t.contractno, t.penalty
                            FROM pricereview_main t
                            JOIN (
                                SELECT contractno, MAX(id) AS max_id
                                FROM pricereview_main
                                GROUP BY contractno
                            ) latest
                            ON latest.contractno = t.contractno
                            AND latest.max_id = t.id
                        ) pm
                    "), 'a.contractno', '=', 'pm.contractno')
            //contract_mt_signed_back 取最新一筆 penalty (罰則判斷用)
            ->leftJoin(DB::raw("
                        (
                            SELECT t.contract_no, t.penalty
                            FROM contract_mt_signed_back t
                            JOIN (
                                SELECT contract_no, MAX(id) AS max_id
                                FROM contract_mt_signed_back
                                GROUP BY contract_no
                            ) latest
                            ON latest.contract_no = t.contract_no
                            AND latest.max_id = t.id
                        ) sb
                    "), 'a.contractno', '=', 'sb.contract_no')

            /* ->leftJoin(DB::raw("
                        (
                            SELECT form_id,flow_code
                            FROM flow p
                            WHERE flow_id = 'wws01'
                        ) sb
                    "), 'a.contractno', '=', 'sb.contract_no') */
            //->leftJoin('customer_master as cm', 'cm.custom_no', '=', 'a.custom_no')
            //->leftJoin('wipwholestatus_vip_custom as vip', 'vip.custom_no', '=', 'a.custom_no')
            //->where('a.contract_type', '=', 'A')//新梯
            ->where('a.status', '=', '1') //0刪除, 1存在
            ->when($type !== 'ALL', function ($query) use ($type) {
                if ($type === 'A' || $type === 'B') {
                    $query->where('a.contract_type', '=', $type);
                }
            })
            ->when(!empty($start), function ($query) use ($start, $field) {
                $query->where($field, '>=', $start);
            })
            ->when(!empty($end), function ($query) use ($end, $field) {
                $query->where($field, '<=', $end);
            });


        //$can_edit = $user->can('menu.5001.edit');
        $user = auth()->user();
        $deprt_name = $user->getDepartmentName();
        $isVice = $user->roles->contains(fn($role) => str_contains($role->name, '副總'));
        //如果是董事長或總經理或副總看得到所有區域
        if ($user->hasRole('董事長') || $user->hasRole('總經理') || $isVice) {
            //看到所有區域資料

        //如果是工事部或公務部看得到所有區域
        } else if (str_contains($deprt_name, '工事部') || str_contains($deprt_name, '工務部')) {
            /*  $account_id = $user->account_id;
            $dataQuery->where(function ($query) use ($userArea, $account_id) {
                $query->whereIn('a.facility_area_no', $userArea)
                    ->orWhere('a.warehouseid', $account_id);
            }); */
        //如果是營業人員，則只顯示自己負責的案件或該地區案件
        }else if ($user->is_sales) {
            /* $account_id = $user->account_id;
            $dataQuery->where(function ($query) use ($userArea, $account_id) {
                $query->whereIn('a.area_no', $userArea)
                    ->orWhereIn('a.facility_area_no', $userArea)
                    ->orWhere('a.salesid', $account_id);
            }); */
        //如果維保人員，只看到該地區案件
        } else if ($user->is_maintenance) {
            //如果有區域權限，則只顯示該區域的資料
            $dataQuery->whereIn('a.facility_area_no', $userArea);
        } else if ($userArea) {
            //如果有區域權限，則只顯示該區域的資料
            $dataQuery->whereIn('a.facility_area_no', $userArea);
        }

        //工堪資料未上傳
        if( $request->boolean('site_not_upload')  ) {
            $dbBPM = DB::connection('bpm');
            $rows = $dbBPM->table('ekp_site_survey_contact_file')
                ->select('fd_zuoFan')
                ->get();
            $hasUpload = array_filter(array_unique($rows->pluck('fd_zuoFan')->toArray()));
            $dataQuery->whereNotIn('a.facilityno', $hasUpload)
                ->whereNotNull('a.facilityno');
        }

        $data = $dataQuery->get();

        /************************************************************************
         *   營業(A) => 營業主管(I) => 設計(B) =>設計主管(C) => 生管(D) => 結案(Z)
         *   A=>I=>B=>C=>D=>Z
         *   工勘(G) => 生管(H) => 結案(Z)
         *   G=>H=>Z
         *************************************************************************/

        foreach ($data as $row) {
            //可否編輯
            /* $row->can_edit = true;
            if (!in_array($row->facility_area_no, $userArea)) {
                $row->can_edit = false;
            } */
            //工勘狀態
            $row->site_survey_status = WipwholeEnum::siteStatus($row->contract_type,$row->site_survey_contact_verify);
            //工務確認
            $gongwuok = 0;
            //if ($row->building_heigh_verify == 0 || $row->building_heigh_verify == 2) $gongwuok += 1; //樓高通報
            if (!in_array($row->site_survey_contact_verify, ['1', 'A'])) $gongwuok += 1; //工勘確認
            $warehouse = $row->warehouse ?? '';
            $row->gongwuok = $gongwuok;
            //營業確認
            $yingyeok = 0;
            if ($row->sales_spec_verify == 0 || $row->sales_spec_verify == 2) $yingyeok += 1;
            if ($row->customer_planning_verify == 0 || $row->customer_planning_verify == 2) $yingyeok += 1;
            if ($row->customer_color_verify == 0 || $row->customer_color_verify == 2) $yingyeok += 1;
            if ($row->customer_style_verify == 0 || $row->customer_style_verify == 2) $yingyeok += 1;
            if ($row->site_survey_contact_form_verify == 0 || $row->site_survey_contact_form_verify == 2) $yingyeok += 1;
            $sales = $row->sales ?? '';
            $row->yingyeok = $yingyeok;
            //設計確認
            $shejiok = 0;
            if ($row->desin_spec_verify == 0 || $row->desin_spec_verify == 2) $shejiok += 1;
            if ($row->desin_planning_verify == 0 || $row->desin_planning_verify == 2) $shejiok += 1;
            if ($row->desin_color_verify == 0 || $row->desin_color_verify == 2) $shejiok += 1;
            if ($row->desin_style_verify == 0 || $row->desin_style_verify == 2) $shejiok += 1;
            if ($row->desin_leader_verify == 0 || $row->desin_leader_verify == 2) $shejiok += 1;
            $row->shejiok = $shejiok;
            //(業務/生管)確認
            $shengguanok = 0;
            if ($row->shengguanok_status == 0 || $row->shengguanok_status == 2) $shengguanok += 1;
            if ($row->prattford_order_date_verify == 0 || $row->prattford_order_date_verify == 2) $shengguanok += 1;
            if ($row->estimated_shipping_date_verify == 0 || $row->estimated_shipping_date_verify == 2) $shengguanok += 1;
            if ($row->estimated_shipping_schedule_date_verify == 0 || $row->estimated_shipping_schedule_date_verify == 2) $shengguanok += 1;
            if ($row->goods_type == 'A' || $row->goods_type == 'C') $shengguanok += 1;
            if ($row->taiwan_goods_type == 'A' || $row->taiwan_goods_type == 'C') $shengguanok += 1;
            if ($row->arrival_date_verify == 'A') $shengguanok += 1;
            $row->shengguanok = $shengguanok;

            //移除不必要的欄位(已計算完的欄位)
            unset(
                $row->building_heigh_verify,
                $row->sales_spec_verify,
                $row->customer_planning_verify,
                $row->customer_color_verify,
                $row->customer_style_verify,
                $row->site_survey_contact_form_verify,
                $row->desin_spec_verify,
                $row->desin_planning_verify,
                $row->desin_color_verify,
                $row->desin_style_verify,
                $row->desin_leader_verify,
                $row->shengguanok_status,
                $row->prattford_order_date_verify,
                $row->estimated_shipping_date_verify,
                $row->estimated_shipping_schedule_date_verify,
                $row->goods_type,
                $row->taiwan_goods_type,
                $row->arrival_date_verify
            );
        }

        //輸出exel
        if ($excel == 1) {

            $headings = [
                '合約號',
                '作番號',
                '號機',
                '客戶名',
                '類型',
                '汰改種',
                '規格',
                '案件分',
                '作番分',
                '合約地',
                '工地地',
                '合約入力日',
                '入力人員',
                '工勘人員',
                '營業員',
                '工勘狀態',
                '工勘確認日(上傳附件)',
                '合約交期(到工地)',
                '下單日(普來特富)',
                '出貨確認單上傳日',
                '排產通知日',
                '上海投產日',
                '上海裝櫃日',
                '海運開船日',
                '預計到貨日(彰濱廠)',
                '實際到貨日(彰濱廠)',
                '預計出貨日(到工地)',
                '正式品出貨日(到工地)',
                '工務確認',
                '營業確認',
                '設計確認',
                '(業務/生管)確認',
                '自裝人員-安裝',
                '發包廠商-安裝',
                '發包日期-安裝',
                '預計開工日-安裝',
                '實際開工日-安裝',
                '實際完工日-安裝',
                '自裝人員-試車',
                '發包廠商-試車',
                '發包日期-試車',
                '預計開工日-試車',
                '實際開工日-試車',
                '實際完工日-試車',
                '安裝完工QC日',
                '安裝完工QC合格日',
                '試車完工QC日',
                '試車竣工QC合格日',
                '官檢日',
                '移交日',
                '工收認列',
                '工收狀態',
                '收款狀況',
                '罰則',
            ];
            $columnWidths = [/* ... */];
            $mapCallback = function($row) {
                return [
                    $row->contractno,
                    $row->facilityno,
                    $row->facility_temp_no,
                    $row->custom,
                    $row->contractno_type,
                    $row->renovate_name,
                    $row->spec,
                    $row->area,
                    $row->facility_area,
                    $row->address,
                    $row->real_address,
                    $row->contract_date,
                    $row->contract_creator,
                    $row->warehouse,
                    $row->sales,
                    $row->site_survey_status,
                    $row->site_survey_contact_verify_at,
                    $row->contract_arrival_date,
                    $row->prattford_order_date,
                    $row->shengguanok_status_file_upload_at,
                    $row->production_notice_date,
                    $row->pre_production_date,
                    $row->shipping_date,
                    $row->estimated_departure_date,
                    $row->estimated_shipping_schedule_date,
                    $row->actual_tofactory_date,
                    $row->real_contract_arrival_date,
                    $row->real_arrival_date,
                    $row->gongwuok,
                    $row->yingyeok,
                    $row->shejiok,
                    $row->shengguanok,
                    $row->install_team,
                    $row->install_outsourcer,
                    $row->install_outsourcer_date,
                    $row->estimate_install_start_date,
                    $row->install_start_date,
                    $row->install_end_date,
                    $row->tryrun_team,
                    $row->tryrun_outsourcer,
                    $row->tryrun_outsourcer_date,
                    $row->estimate_tryrun_start_date,
                    $row->tryrun_start_date,
                    $row->tryrun_end_date,
                    $row->install_qc_date,
                    $row->install_end_qc_date,
                    $row->qc_date,
                    $row->end_qc_date,
                    $row->official_check_date,
                    $row->delivery_date,
                    $row->facility_transfer_date,
                    $row->facility_transfer_type,
                    $row->real_amount,
                ];
            };

            $title='作番大日程';
            // 生成檔案名稱
            $filename = $title . '_' . date('Ymd') . '.xlsx';

            return Excel::download(
                new \App\Exports\TableExport($dataQuery, $headings, $columnWidths, $mapCallback),
                $filename
            );

            /* $excelData = $data->map(function($row) {
                return [
                    '合約號'            => $row->contractno,
                    '作番號'            => $row->facilityno,
                    '號機'              => $row->facility_temp_no,
                    '客戶名稱'          => $row->custom,
                    '類型'              => $row->contractno_type,
                    '汰改種類'          => $row->renovate_name,
                    '規格'              => $row->spec,
                    '案件分區'          => $row->area,
                    '作番分區'          => $row->facility_area,
                    '合約地址'          => $row->address,
                    '工地地址'          => $row->real_address,
                    '合約入力日'        => $row->contract_date,
                    '入力人員'          => $row->contract_creator,
                    '工勘人員'          => $row->warehouse,
                    '營業員'            => $row->sales,
                    '工勘狀態'              => $row->site_survey_status,
                    '工勘確認日(上傳附件)' => $row->site_survey_contact_verify_at,
                    '合約交期(到工地)'  => $row->contract_arrival_date,
                    '下單日(普來特富)'  => $row->prattford_order_date,
                    '出貨確認單上傳日'  => $row->shengguanok_status_file_upload_at,
                    '排產通知日'        => $row->production_notice_date,
                    '上海投產日'        => $row->pre_production_date,
                    '上海裝櫃日'        => $row->shipping_date,
                    '海運開船日'        => $row->estimated_departure_date,
                    '預計到貨日(彰濱廠)' => $row->estimated_shipping_schedule_date,
                    '實際到貨日(彰濱廠)' => $row->actual_tofactory_date,
                    '預計出貨日(到工地)' => $row->real_contract_arrival_date,
                    '正式品出貨日(到工地)' => $row->real_arrival_date,
                    '工務確認'        => $row->gongwuok,
                    '營業確認'        => $row->yingyeok,
                    '設計確認'        => $row->shejiok,
                    '(業務/生管)確認'  => $row->shengguanok,
                    '自裝人員-安裝'   => $row->install_team,
                    '發包廠商-安裝'   => $row->install_outsourcer,
                    '發包日期-安裝'   => $row->install_outsourcer_date,
                    '預計開工日-安裝' => $row->estimate_install_start_date,
                    '實際開工日-安裝' => $row->install_start_date,
                    '實際完工日-安裝' => $row->install_end_date,
                    '自裝人員-試車'   => $row->tryrun_team,
                    '發包廠商-試車'   => $row->tryrun_outsourcer,
                    '發包日期-試車'   => $row->tryrun_outsourcer_date,
                    '預計開工日-試車' => $row->estimate_tryrun_start_date,
                    '實際開工日-試車' => $row->tryrun_start_date,
                    '實際完工日-試車' => $row->tryrun_end_date,
                    '安裝完工QC日'    => $row->install_qc_date,
                    '安裝完工QC合格日' => $row->install_end_qc_date,
                    '試車完工QC日'    => $row->qc_date,
                    '試車竣工QC合格日' => $row->end_qc_date,
                    '官檢日'          => $row->official_check_date,
                    '移交日'          => $row->delivery_date,
                    '工收認列'        => $row->facility_transfer_date,
                    '工收狀態'        => $row->facility_transfer_type,
                    '收款狀況'        => $row->real_amount,
                    '罰則'            => $row->penalty,
                ];
            });
            $columnWidths = [
                'A' => 10,   //合約號
                'B' => 12,   //作番號
                'C' => 8,    //號機
                'D' => 20,   //客戶名稱
                'E' => 6,    //類型
                'F' => 10,   //汰改種類
                'G' => 30,   //規格
                'H' => 8,    //案件分區
                'I' => 8,    //作番分區
                'J' => 40,   //合約地址
                'K' => 40,   //工地地址
                'L' => 12,   //合約入力日
                'M' => 10,   //入力人員
                'N' => 10,   //工勘人員
                'O' => 10,   //營業員
                'P' => 10,   //工勘狀態
                'Q' => 15,   //工勘確認日(上傳附件)
                'R' => 15,   //合約交期(到工地)
                'S' => 15,   //下單日(普來特富)
                'T' => 15,   //出貨確認單上傳日
                'U' => 15,   //排產通知日
                'V' => 15,   //上海投產日
                'W' => 15,   //上海裝櫃日
                'X' => 15,   //海運開船日
                'Y' => 18,   //預計到貨日(彰濱廠)
                'Z' => 18,   //實際到貨日(彰濱廠)
                'AA' => 18,  //預計出貨日(到工地)
                'AB' => 18,  //正式品出貨日(到工地)
                'AC' => 8,   //工務確認
                'AD' => 8,   //營業確認
                'AE' => 8,   //設計確認
                'AF' => 10,  //(業務/生管)確認
                'AG' => 20,  //自裝人員-安裝
                'AH' => 20,  //發包廠商-安裝
                'AI' => 15,  //發包日期-安裝
                'AJ' => 15,  //預計開工日-安裝
                'AK' => 15,  //實際開工日-安裝
                'AL' => 15,  //實際完工日-安裝
                'AM' => 20,  //自裝人員-試車
                'AN' => 20,  //發包廠商-試車
                'AO' => 15,  //發包日期-試車
                'AP' => 15,  //預計開工日-試車
                'AQ' => 15,  //實際開工日-試車
                'AR' => 15,  //實際完工日-試車
                'AS' => 15,  //安裝完工QC日
                'AT' => 18,  //安裝完工QC合格日
                'AU' => 15,  //試車完工QC日
                'AV' => 18,  //試車竣工QC合格日
                'AW' => 12,  //官檢日
                'AX' => 12,  //移交日
                'AY' => 15,  //工收認列
                'AZ' => 10,  //工收狀態
                'BA' => 15,  //收款狀況
                'BB' => 8,   //罰則
            ];

            $title='作番大日程';
            // 生成檔案名稱
            $filename = $title . '_' . date('Ymd') . '.xlsx';

            // 返回 Excel 下載
            return Excel::download(new TableExport($excelData, $columnWidths), $filename); */
        }

        return response()->json($data);
    }

    //編輯
    public function edit($id)
    {
        //出貨確認單已搬移檔案
        $data['option'] = (object)[];
        $dbWMS = DB::connection('wms_old');
        $wip = $dbWMS->table('wipwholestatus as a')
            ->select(
                'a.id', //大日程id
                'a.contractno', //合約號
                'a.contract_type', //合約類型(A新梯,B汰改)
                DB::raw("
                    CASE
                        WHEN ex.is_free = 1 THEN 'M1F'
                        ELSE i.renovate_name
                    END as renovate_name
                "),
                'a.facilityno', //作番號
                'a.facility_temp_no', //號機
                'a.longitude', //經度
                'a.latitude', //緯度
                'a.facility_kind',
                'a.renovate_type',
                'a.numberofpassenger',
                'a.weight',
                'a.numberofstop',
                'a.numberoffloor',
                'a.opentype',
                'a.speed',
                'a.custom', //客戶
                'b.area_short as area', //案件分區
                'c.area_short as facility_area', //作番分區
                'a.area_no',
                'a.facility_area_no',
                'a.address', //合約地址
                'a.real_address', //工地地址
                'a.site_manager',
                'a.contract_arrival_date', //合約交期(到工地)
                'a.real_contract_arrival_date', //預計交期(到工地)
                //工務
                'ex.elevator_status', //電梯狀態
                'a.shengguanok_status_file',//出貨確認單
                'a.install_start_date', //實際安裝開工日
                'a.install_end_date', //實際安裝完工日
                'a.tryrun_start_date', //實際試車開工日
                'a.tryrun_end_date', //實際試車完工日
                'a.salesid',
                'a.warehouseid',
                'a.site_survey_contact_verify', //工勘確認
                'a.site_survey_contact_verify_at', //工勘確認時間
                'a.site_survey_contact_verify_file',//工勘資料
                'a.warehouse_remark', //備註
                //營業
                'a.association_check_type', //官檢類型
                'a.sales_spec_verify', //營業確認規格
                'a.customer_planning_verify', //客戶計劃圖
                'a.real_custom_name', //客戶計劃圖-客戶名稱
                'a.customer_planning_verify_file', //客戶計劃圖-上傳檔案
                'g.customer_planning_verify_sign', //客戶計劃圖-簽名
                'a.customer_color_verify', //客戶確認顏色
                'a.customer_color_verify_file', //客戶確認顏色-上傳檔案
                'a.customer_style_verify', //客戶確認樣式
                'a.customer_style_verify_file', //客戶確認樣式-上傳檔
                'a.site_survey_contact_form_verify',//工勘聯絡表
                'a.site_survey_contact_form_verify_file',//工勘聯絡表-上傳檔案
                'a.all_remark', //總備註
                'a.marketing_remark', //營業備註
                'a.delivery_date', //移交日
                'a.official_check_date', //官檢日
                'a.free_warranty_start_time',//保養開始月份
                'a.free_warranty_months',//保養月數
                'a.free_warranty_months_add_month',//贈送月數
                'a.sales_spec_verify_file', //營業規格-上傳檔案
                'a.official_check_1_file', //官檢附件1
                'a.official_check_2_file', //官檢附件2
                'a.official_check_3_file', //官檢附件3
                'a.official_check_4_file', //官檢附件4
                'a.official_check_5_file', //官檢附件5
                'a.official_check_6_file', //官檢附件6
                'a.official_check_7_file', //官檢附件7
                'a.official_check_final_file', //完整許可證
                'a.official_check_license_date', //許可證到期日
                //設計
                'a.desin_documents_verify_file', //追加技術文件
                'a.desin_remark', //設計備註
                'a.desin_leader_remark', //設計主管備註
                //業務
                'a.shengguanok_status',//已備齊時間
                'a.prattford_order_date_verify',//下單日(下單普來特富)
                'a.prattford_order_date',
                'a.goods_type',//普來特富(發貨類別)
                'a.goods_type_date',
                'a.taiwan_goods_type',//台灣自理項目(發貨類別)
                'a.taiwan_goods_type_date',
                'a.yewu_remark', //業務備註
                //生管
                'a.estimated_shipping_schedule_date_verify',
                'a.estimated_shipping_schedule_date',
                'a.arrival_date_verify',
                'a.actual_tofactory_date',
                'a.real_arrival_date',//正式品出貨日(到工地)
                'ex.tmp_delivery_date',//臨時品出貨日(到工地)
                'a.shengguan_remark', //生管備註
                //品証
                'pin.assign_inspector', //指派檢查員
                'pin.rail_mid_qc_date', //導軌中間QC日
                'pin.rail_mid_end_qc_date', //導軌中間QC合格日
                'pin.install_qc_date', //安裝完工QC日
                'pin.install_end_qc_date',//安裝完工QC合格日
                'a.qc_date', //試車完工QC日
                'a.end_qc_date',//試車完工QC合格日
                'pin.official_test_score_sheet_file1', //
                'pin.official_CI_quickreport_file1', //
                'pin.official_test_score_sheet_file2', //
                'pin.official_CI_quickreport_file2', //
                'pin.official_test_score_sheet_file', //
                'pin.official_CI_quickreport_file', //
                'a.official_check_date',//官檢日
                'a.office_check_file_check_status',//官檢資料是否正確
                'a.official_check_file',//官檢資料
                'a.pinzheng_remark',//品証備註
                //工務助理
                'a.install_outsourcer',//發包廠商-安裝
                'a.install_outsourcer_date', //發包日期-安裝
                'a.estimate_install_start_date',//預計開工日-安裝
                'a.estimate_install_end_date',//預計完工日-安裝
                'a.tryrun_outsourcer',//發包廠商-試車
                'a.tryrun_outsourcer_date', //發包日期-試車
                'a.estimate_tryrun_start_date',//預計開工日-試車
                'a.estimate_tryrun_end_date',//預計完工日-試車
                'a.warehouse_assistant_remark',//工務助理備註
                'a.facility_transfer_date',//工收認列
                'a.facility_transfer_type',//工收狀態
                'a.completion_acceptance_file',//安裝完工驗收單

                //普萊特富
                'a.plan_diagram_file', //安裝圖附件
                'h.main_parts_layout_table_file', //主要部品配置表
                'a.official_check_8_file', //昇降機設計書
                'a.official_check_9_file', //強度計算書

                'd.name as sales',//營業人員
                'e.name as warehouse',//工勘人員
                'ex.surveyor',//工事組長ID
                //'f.name as surveyor'//工事組長
            )
            ->leftJoin('wipwholestatus_extra as ex', 'ex.wip_id', '=', 'a.id')
            ->leftJoin('wip_pinzheng_file as pin', 'pin.wip_id', '=', 'a.id')
            ->leftJoin('area as b', 'b.area_no', '=', 'a.area_no')
            ->leftJoin('area as c', 'c.area_no', '=', 'a.facility_area_no')
            ->leftJoin('account as d', 'd.accountid', '=', 'a.salesid')
            ->leftJoin('account as e', 'e.accountid', '=', 'a.warehouseid')
            ->leftJoin('account as f', 'f.accountid', '=', 'ex.surveyor')
            ->leftJoin('renovate_type as i', 'i.renovate_type', '=', 'a.renovate_type')
            ->leftJoin(DB::raw("
                (
                    SELECT *
                    FROM wipwholestatus_customer_planning_verify_sign s
                    WHERE s.id = (
                        SELECT MAX(id)
                        FROM wipwholestatus_customer_planning_verify_sign
                        WHERE wipwholestatus_id = s.wipwholestatus_id
                    )
                ) as g
            "), 'g.wipwholestatus_id', '=', 'a.id')
            ->leftJoin(DB::raw("
                (
                    SELECT *
                    FROM whipwholestatus_main_parts_layout_table s
                    WHERE s.id = (
                        SELECT MAX(id)
                        FROM whipwholestatus_main_parts_layout_table
                        WHERE wipwholestatus_id = s.wipwholestatus_id
                    )
                    AND s.status = 1
                ) as h
            "), 'h.wipwholestatus_id', '=', 'a.id')
            //->leftJoin('wipwholestatus_customer_planning_verify_sign as g', 'g.wipwholestatus_id', '=', 'a.id')
            //->leftJoin('pltf_shipment_data as f', 'f.mfg_no', '=', 'a.facilityno')
            ->where('a.id', $id)->first();
        //ddd($wip);
        $data['data'] = $wip;
        $model = Wipwholestatus::find($wip->id);
        $area_no = $wip->facility_area_no ?? '';

        //入力人員與時間
        $data['data']->creator = Users::GetCreator($wip->contractno);
        //工勘人員 (出貨前處理人員)
        $data['option']->warehouse = Users::GetWarehouses($area_no, $wip->warehouseid);
        //工事組長(工進人員) (出貨後處理人員)
        $data['option']->surveyor = Users::GetSurveyors($area_no, $wip->surveyor);
        //電梯狀態
        //$data['data']->siteConfirmation = Wipwhole::siteConfirmation($id);
        $data['option']->elevatorStatus = WipwholeEnum::elevatorStatus();
        //工勘狀態
        $data['option']->siteSurveyStatus = WipwholeEnum::siteStatus($wip->contract_type);
        $data['data']->site_survey_contact_verify = Wipwhole::getLastItemFromString($data['data']->site_survey_contact_verify);
        //工勘資料
        $data['data']->siteSurveyUploadLink = Wipwhole::getSiteSurveyUploadLink($wip);
        $data['data']->siteSurveyContactFileFdIds = Wipwhole::getSiteSurveyContactFileFdIds($wip);
        $data['data']->siteSurveyFile = Wipwhole::getSiteSurveyFile($wip);
        //ddd($data['data']->siteSurveyFile);
        $data['data']->site_survey_contact_verify_file = $wip->site_survey_contact_verify_file ? OldWms::get_link($wip->site_survey_contact_verify_file) : null;
        //工事安裝缺失修改確認單
        $data['data']->repair_check_file = Wipwhole::repairCheckFile($id);
        //工事試車缺失修改確認單
        $data['data']->repair_tryrun_check_file = Wipwhole::repairTryrunCheckFile($id);
        //自裝人員
        $userMap = InstallDailyTeam::getUserMap($id);
        $data['data']->installation_team_leader = $userMap[1][1];
        $data['data']->installation_team_member = $userMap[1][2];
        $data['data']->tryrun_team_leader = $userMap[2][1];
        $data['data']->tryrun_team_member = $userMap[2][2];
        //安裝自裝人員選項
        $data['option']->install_users = Wipwhole::getWorkTeam(1,$area_no,$userMap[1]);
        //試車自裝人員選項
        $data['option']->trial_users = Wipwhole::getWorkTeam(2,$area_no,$userMap[2]);
        //營業人員
        $data['data']->sales = User::where('account_id', $wip->salesid)->first();
        //營業主管
        $managerA = User::role('營銷處-處長')->where('area_no', $wip->area_no)->first();
        $managerB = User::role('🧊當區契約經理')->where('area_no', $wip->area_no)->first();

        if($wip->contract_type=='A'){
            $data['data']->sales_managerA = $managerA;
            $data['data']->sales_managerB = $managerA;
        }else{
            $data['data']->sales_managerA = $managerA;
            $data['data']->sales_managerB = $managerB;
        }
        //取得BPM規調
        $data['data']->bpm_spec_id = Wipwhole::getBpmSpec($wip->facilityno);
        //取得BPM工事移交申請單
        $data['data']->bpm_cons = Wipwhole::getBpmConstruction($wip);
        //ddd($data['data']->bpm_cons);
        //客戶計劃圖(客戶簽字)
        $data['data']->customer_planning_verify_sign_file = Wipwhole::customerPlanningVerifyFileSign($id);
        //送審資料
        $data['data']->check_file = Wipwhole::link($model, 'check_file');
        //規調BPM是否需要審查
        $data['data']->fd_submittal_data = Wipwhole::getFdSubmittalData($wip->facilityno);
        //免保起始~結束月數
        $scheduleMonths = Schedule::select(DB::raw("DATE_FORMAT(duedate, '%Y-%m') as duedate"))
            ->where('contractno', $wip->contractno)
            ->where('facilityno', $wip->facilityno)
            ->whereNull('deleted_at')
            ->orderBy('duedate', 'asc')
            ->pluck('duedate')
            ->toArray();
        $monthCount = count($scheduleMonths);
        $startYm = $scheduleMonths[0] ?? '';
        $endYm = $scheduleMonths[$monthCount - 1] ?? '';
        if ($startYm && $endYm && $monthCount > 0) {
            $data['data']->schedule_date_range = "{$startYm} ~ {$endYm}  ({$monthCount}個月)";
        } else {
            $data['data']->schedule_date_range = '';
        }

        $data['data']->delivery_is_finish = ($data['data']->bpm_cons && $data['data']->bpm_cons->doc_status=='30') ? true : false;

        $data['data']->outsourcing_contract = Wipwhole::getOutsourcingContract($wip);
        //ddd($data['data']->outsourcing_contract);
        //指派檢查員
        $data['data']->assign_inspector = $wip->assign_inspector ? User::getNameByAccountId($wip->assign_inspector) . " ({$wip->assign_inspector})" : null;
        //收款進度
        $data['data']->outstanding = Wipwhole::get_outstanding($wip);
        //檔案連結
        $data['data']->shengguanok_status_file = Wipwhole::link($model, 'shengguanok_status_file');//出貨確認單
        $data['data']->sales_spec_verify_file = Wipwhole::link($model, 'sales_spec_verify_file');//營業規格
        $data['data']->customer_planning_verify_file = Wipwhole::link($model, 'customer_planning_verify_file');//客戶計劃圖(意匠圖)
        $data['data']->customer_color_verify_file = Wipwhole::link($model, 'customer_color_verify_file');//客戶顏色
        $data['data']->customer_style_verify_file = Wipwhole::link($model, 'customer_style_verify_file');//客戶樣式
        $data['data']->site_survey_contact_form_verify_file = Wipwhole::link($model, 'site_survey_contact_form_verify_file');//工勘聯絡表
        $data['data']->official_check_final_file = Wipwhole::link($model, 'official_check_final_file');//完整許可證
        //設計
        $data['data']->parts_planning_file = Wipwhole::link_wip($model, 'parts_planning_file');//部品計畫表
        $data['data']->technical_doc_dependencies_file = Wipwhole::link_wip($model, 'technical_doc_dependencies_file');//部品計畫表
        $data['data']->desin_documents_verify_file = Wipwhole::link($model, 'desin_documents_verify_file');//追加技術文件
        //品証
        $data['data']->official_test_score_sheet_file1 = Wipwhole::link_pin($model, 'official_test_score_sheet_file1');//導軌檢查表
        $data['data']->official_test_score_sheet_file2 = Wipwhole::link_pin($model, 'official_test_score_sheet_file2');//完工檢查表
        $data['data']->official_test_score_sheet_file = Wipwhole::link_pin($model, 'official_test_score_sheet_file');//試驗成績表
        $data['data']->official_CI_quickreport_file1 = Wipwhole::link_pin($model, 'official_CI_quickreport_file1');//
        $data['data']->official_CI_quickreport_file2 = Wipwhole::link_pin($model, 'official_CI_quickreport_file2');//
        $data['data']->official_CI_quickreport_file = Wipwhole::link_pin($model, 'official_CI_quickreport_file');//
        $data['data']->official_check_file = Wipwhole::link($model, 'official_check_file');//官檢資料
        $data['data']->completion_acceptance_file = Wipwhole::link_wip($model, 'completion_acceptance_file');//安裝完工驗收單
        $data['data']->delivery_date_file = Wipwhole::link_wip($model, 'delivery_date_file');//移交附件
        


        $data['data']->plan_diagram_file = $data['data']->plan_diagram_file?'https://www.masada.com.tw/wms/'.$wip->plan_diagram_file:'';
        $data['data']->official_check_8_file = $data['data']->official_check_8_file?'https://www.masada.com.tw/wms/'.$wip->official_check_8_file:'';
        $data['data']->official_check_9_file = $data['data']->official_check_9_file?'https://www.masada.com.tw/wms/'.$wip->official_check_9_file:'';
        $data['data']->main_parts_layout_table_file = $data['data']->main_parts_layout_table_file?'https://www.masada.com.tw/wms/'.$wip->main_parts_layout_table_file:'';



        //流程
        $data['data']->status = Wipwhole::getFlowStatus($wip);
        //取得所有確認時間
        $data['data']->confirmed = WipwholestatusChanges::with('applicant')
            ->where('wip_id', $id)
            ->where('status', 1)
            ->orderByDesc('approved_at')
            ->get()
            ->unique('field_name')
            ->mapWithKeys(function ($item) {
                $name = $item->applicant?->name ?? '';
                $account = $item->applicant?->account_id ?? '';
                return [
                    $item->field_name => [
                        $account ? "{$name}({$account})" : $name,
                        $item->applied_at ? $item->applied_at->format('Y-m-d H:i') : ''
                    ]
                ];
            })
            ->toArray();
        //ddd($data);
        //舊網址連結
        if($wip->contract_type=='A'){
            $data['old_link'] = OldWms::get_link_iframe('wipwhole-rec-invoice-edit.php') . '&id=';
        }else{
            $data['old_link'] = OldWms::get_link_iframe('wipwhole-renovate-rec-invoice-edit.php') . '&id=';
        }
        $data['data']->isAssistantManager = auth()->user()->hasAnyRole(['超級管理員', '工事助理-組長']);//工收認列權限
        $data['data']->canDelivery = auth()->user()->hasAnyRole(['超級管理員', '工事助理-組長', '工事助理', '工事助理', '工事部-資深經理', '工事部-經理']);//移交日權限
        $data['isEdit'] = true;
        $data['id'] = $id;
        $data['title'] = '大日程' . $data['data']->facilityno;
        return view('pages.plant.wipwhole.wipwhole-edit', $data);
    }

    //更改紀錄
    public function changes(Request $request) {
        $type = $request->input('type');
        $btn = $type == 1?'
            <button type="button" class="btn btn-sm btn-primary ml-2" @click="apply_change()">申請變更</button>
            <span class="userG absolute right-6 top-6">審核人： 楊玉如、蘇鳳怡、黃守福</span>
        ':'';
        return view('partials.table-detail', [
            'title' => '變更紀錄[<span x-text="fieldName"></span>] <small>(2025-09-10以前無變更紀錄)</small> ' . $btn,
        ]);
    }
    public function changes_detail(Request $request) {
        $id = $request->input('id');
        $field = $request->input('field');
        $otherFieldsJson = $request->input('other_fields');


        $otherFields = $otherFieldsJson ? json_decode($otherFieldsJson, true) : [];
        $fields = is_array($otherFields) && !empty($otherFields)
            ? array_merge([$field], $otherFields)
            : [$field];

        $data = WipwholestatusChanges::with(['applicant', 'approver', 'files'])
                                    ->where('wip_id', $id)
                                    //->where('field_name', $field)
                                    ->whereIn('field_name', $fields)
                                    ->orderByDesc('approved_at')
                                    ->get();
        // 為每筆變更記錄加入檔案 URL
        $data->each(function ($change) {
            $change->file_urls = $change->files->map(function ($file) {
                $previewUrl = URL::signedRoute('files.preview', [
                    'hash' => Hashids::encode($file->id),
                    'ext' => pathinfo($file->filename, PATHINFO_EXTENSION),
                ], now()->addMinutes(5));
                return [
                    'id' => $file->id,
                    'filename' => $file->filename,
                    'original_name' => $file->original_name,
                    'url' => $previewUrl
                ];
            });
        });
        return response()->json($data);
    }
    //申請變更
    public function apply_change(Request $request) {
        $data['isEdit'] = true;
        $data['areas'] = Area::toArray();
        return view('pages.plant.wipwhole.apply_change', $data);
    }
    public function apply_change_store(Request $request) {
        try{
            //ddd($request->all());
            $id = $request->input('id');
            $field = $request->input('field');
            $file = $request->file('attachment');
            $wip = Wipwholestatus::find($id);
            if(!$wip) {
                return response()->json(['error' => '無此筆資料'], 400);
            }
            /* if(!isset($wip->{$field})) {
                return response()->json(['error' => '無此欄位'], 400);
            } */

            if( in_array($field, ['area_no','facility_area_no']) ) {
                $old_value = Area::txt($wip->{$field});
                $new_value = Area::txt($request->input('new_value'));
            }else{
                $old_value = $wip->{$field};
                $new_value = $request->input('new_value');
            }

            $changes = WipwholestatusChanges::create([
                'wip_id'        => $id,
                'contract_no'   => $wip->contractno,
                'facility_no'   => $wip->facilityno,
                'field_name'    => $field,
                'old_value'     => $old_value,
                'new_value'     => $new_value,
                'reason'        => $request->input('reason'),
                'applicant_id'  => Auth::id(),
                'applied_at'    => now(),
                'status'        => 0,
                'change_type'   => 1, //申請變更
            ]);
            if($file){
                //儲存檔案
                Files::storeFile($file, $changes, $field);
            }

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return error_response($e);
        }
    }


    //更新單一欄位
    public function update_field(Request $request, $id)
    {
        $created_by = auth()->id();
        try {
            DB::beginTransaction();
            $dbWMS = DB::connection('wms_old');
            $dbWMS->beginTransaction();
            $field = $request->input('field'); // 欄位名稱
            $value = $request->input('value'); // 欄位值
            $usersMap = User::all()->keyBy('id');
            $updated = true;
            $notallowedFields = [ //不允許更改的欄位
                'id',
                'contractno',
                'contract_type',
                'facilityno',
            ];
            // 不允許空值
            /* if (is_null($value) || $value === '' || (is_array($value) && empty($value))) {
                return response()->json(['error' => '不允許空值'], 400);
            } */
            // 不允許更改的欄位
            if (in_array($field, $notallowedFields)) {
                throw new \Exception('不允許更改此欄位');
                //return response()->json(['error' => '不允許更改此欄位'], 400);
            }
            $wip = Wipwholestatus::find($id);

            //工事組長
            if ($field == 'surveyor') {
                $old_value = Users::GetSurveyorId($id);
                $dbWMS->table('wipwholestatus_extra')->updateOrInsert(
                    ['wip_id' => $id],
                    ['surveyor' => $value]
                );
            //電梯狀態
            } else if ($field == 'elevator_status') {
                $old_value = $dbWMS->table('wipwholestatus_extra')->where('wip_id', $id)->value($field);
                $old_value = WipwholeEnum::elevatorStatus($old_value);
                //ddd($old_value);
                $dbWMS->table('wipwholestatus_extra')->updateOrInsert(
                    ['wip_id' => $id],
                    ['elevator_status' => $value]
                );
                $value = WipwholeEnum::elevatorStatus($value);
            //電梯狀態
            /* } else if ($field == 'siteConfirmation') {
                $old_value = Wipwhole::siteConfirmation($id);
                WipwholestatusSiteConfirmation::create([
                    'wip_id' => $id,
                    'confirmation' => $value,
                    'created_by' => $created_by,
                ]); */
            //安裝自裝人員(班長)
            } else if ($field == 'installation_team_leader') {
                $userMap = InstallDailyTeam::getUserMap($id);
                InstallDailyTeam::updateTeamMembers($id, 1, 1, $value);
                $old_value = Users::UserArrayToNameString($userMap[1][1]);
                $value = Users::UserArrayToNameString($value);
            //安裝自裝人員(組員)
            } else if ($field == 'installation_team_member') {
                $userMap = InstallDailyTeam::getUserMap($id);
                InstallDailyTeam::updateTeamMembers($id, 1, 2, $value);
                $old_value = Users::UserArrayToNameString($userMap[1][2]);
                $value = Users::UserArrayToNameString($value);
            //試車自裝人員(班長)
            } else if ($field == 'tryrun_team_leader') {
                $userMap = InstallDailyTeam::getUserMap($id);
                InstallDailyTeam::updateTeamMembers($id, 2, 1, $value);
                $old_value = Users::UserArrayToNameString($userMap[2][1]);
                $value = Users::UserArrayToNameString($value);
            //試車自裝人員(組員)
            } else if ($field == 'tryrun_team_member') {
                $userMap = InstallDailyTeam::getUserMap($id);
                InstallDailyTeam::updateTeamMembers($id, 2, 2, $value);
                $old_value = Users::UserArrayToNameString($userMap[2][2]);
                $value = Users::UserArrayToNameString($value);
            //客戶計劃圖(客戶簽字)
            } else if ($field == 'customer_planning_verify_sign') {
                $old_value = $dbWMS->table('wipwholestatus_customer_planning_verify_sign')
                                ->where('wipwholestatus_id', $id)
                                ->orderByDesc('id')
                                ->value('customer_planning_verify_sign');
                $dbWMS->table('wipwholestatus_customer_planning_verify_sign')->updateOrInsert(
                    [
                        'wipwholestatus_id' => $id,
                        'status' => 1
                    ],
                    [
                        'customer_planning_verify_sign' => $value,
                        'status' => 1,
                    ]
                );
            
            //品証欄位
            } else if ($field == 'rail_mid_qc_date' || $field == 'rail_mid_end_qc_date' || $field == 'install_qc_date' || $field == 'install_end_qc_date') {
                $old_value = $dbWMS->table('wip_pinzheng_file')->where('wip_id', $id)->value($field);
                $updateData = [$field => $value];
                $updated = $dbWMS->table('wip_pinzheng_file')->updateOrInsert(
                    ['wip_id' => $id],
                    $updateData
                );
                //$updated = $dbWMS->table('wip_pinzheng_file')->where('wip_id', $id)->update($updateData);
            } else if ($field == 'tmp_delivery_date') {
                $old_value = $dbWMS->table('wipwholestatus_extra')->where('wip_id', $id)->value($field);
                $updateData = [$field => $value];
                $updated = $dbWMS->table('wipwholestatus_extra')->where('wip_id', $id)->update($updateData);
            //wipwholestatus內資料
            } else {
                $old_value = $dbWMS->table('wipwholestatus')->where('id', $id)->value($field);
                $updateData = [$field => $value];
                $updated = $dbWMS->table('wipwholestatus')->where('id', $id)->update($updateData);
            }

            //移交日(執行免保計畫)
            if($field == 'delivery_date' && !$old_value) {
                $result = Wipwhole::executeFreeMaintPlan($id);
                if (!$result['success']) {                    
                    throw new \Exception($result['message']);
                    //return response()->json(['error' => $result['message']], 400);
                }
            }

            //M0468 => 黃翔國(M0468)
            if( in_array($field, ['warehouseid','surveyor']) ) {
                $old_value = Users::AccountIdToNameAndAccountId($old_value);
                $value = Users::AccountIdToNameAndAccountId($value);
            }

            //工勘狀態
            if( $field == 'site_survey_contact_verify' ) {
                $old_value = WipwholeEnum::siteStatus($wip->contract_type,$old_value);
                $value = WipwholeEnum::siteStatus($wip->contract_type,$value);
            }
            
            //官檢資料
            if( $field == 'office_check_file_check_status' ) {
                $old_value = WipwholeEnum::getRightOrWrong($old_value);
                $value = WipwholeEnum::getRightOrWrong($value);
            }

            //進行中
            if( in_array($field, [
                'sales_spec_verify',
                'customer_planning_verify',
                'customer_planning_verify_sign',
                'customer_color_verify',
                'customer_style_verify',
                'site_survey_contact_form_verify',
                'shengguanok_status',
                'prattford_order_date_verify',
                'goods_type',
                'taiwan_goods_type',
                'estimated_shipping_schedule_date_verify',
                ]) ) {
                $old_value = WipwholeEnum::getDoingOrNot($old_value);
                $value = WipwholeEnum::getDoingOrNot($value);
            }

            if( in_array($field, [
                'goods_type',
                'taiwan_goods_type',
                ]) ) {
                $old_value = WipwholeEnum::goodsType($old_value);
                $value = WipwholeEnum::goodsType($value);
            }        

            //實際到貨日(到彰濱廠日)
            if( $field == 'arrival_date_verify' ) {
                $old_value = WipwholeEnum::arrivalDateVerify($old_value);
                $value = WipwholeEnum::arrivalDateVerify($value);
            }

            //工收狀態
            if( $field == 'facility_transfer_type' ) {
                $old_value = WipwholeEnum::facilityTransferType($old_value);
                $value = WipwholeEnum::facilityTransferType($value);
            }

            if ($updated) {
                //記錄變更
                $now = now();
                $user = auth()->user();
                if (is_array($old_value)) {
                    $old_value = json_encode($old_value, JSON_UNESCAPED_UNICODE);
                }
                if (is_array($value)) {
                    $value = json_encode($value, JSON_UNESCAPED_UNICODE);
                }
                $wip = Wipwholestatus::find($id);
                WipwholestatusChanges::create([
                    'wip_id' => $id,
                    'contract_no' => $wip->contractno,
                    'facility_no' => $wip->facilityno,
                    'field_name' => $field,
                    'old_value' => $old_value,
                    'new_value' => $value,
                    'reason' => null,
                    'applicant_id' => auth()->id(),
                    'applied_at' => $now,
                    'approver_id' => null,
                    'approved_at' => $now, //自動通過
                    'status' => 1,
                    'change_type' => 2,
                ]);

                $dbWMS->commit();
                DB::commit();
                //檢查這個階段通過了嗎
                return response()->json([
                    'success' => true,
                    'confirmed' => [
                        'name' => "{$user->name}({$user->account_id})",
                        'time' => $now->format('Y-m-d H:i')
                    ]
                ]);
            } else {
                if(!auth()->user()->isSuperAdmin()) {
                    throw new \Exception('未修改資料');
                }                
                //return response()->json(['error' => '未修改資料']);
            }
        } catch (\Exception $e) {
            $dbWMS->rollBack();
            DB::rollBack();
            return response()->json([
                'success' => false, 
                'error' => $e->getMessage()
            ], 400);
        }
    }

    //更新檔案
    public function upload_field(Request $request, $id)
    {
        $dbWMS = DB::connection('wms_old');
        $field = $request->input('field'); // 取得欄位名稱
        $file = $request->file('file');    // 取得檔案
        $now = now();
        //$user = auth()->user();
        $user = auth()->user() ?? User::find(0);
        if (!$file) {
            return response()->json(['success' => false, 'error' => '沒有檔案']);
        }

        $old_file = Files::where('fileable_type', 'App\Models\WMS\Wipwholestatus')
                        ->where('fileable_id', $id)
                        ->where('category', $field)
                        ->orderBy('created_at', 'desc')
                        ->first();
        $wip = Wipwholestatus::find($id);
        //儲存檔案
        $path = Files::storeFile($file, $wip, $field);

        if($field=='shengguanok_status_file'){
            //更新wipwholestatus的出貨確認單欄位
            $dbWMS->table('wipwholestatus')->where('id', $id)->update([
                'shengguanok_status_file' => 1,
                'shengguanok_status_file_upload_at' => $now,
            ]);
        } else if($field=='official_test_score_sheet_file1' || $field=='official_test_score_sheet_file2' || $field=='official_test_score_sheet_file' ||
                  $field=='official_CI_quickreport_file1' || $field=='official_CI_quickreport_file2' || $field=='official_CI_quickreport_file'){
            $dbWMS->table('wip_pinzheng_file')->where('wip_id', $id)->update([
                $field => 1,
            ]);
        } else if($field=='parts_planning_file'){
            $dbWMS->table('wipwholestatus_extra')->updateOrInsert(
                ['wip_id' => $id],
                ['parts_planning_file_at' => $now]
            );
        } else if($field=='technical_doc_dependencies_file'){
            $dbWMS->table('wipwholestatus_extra')->updateOrInsert(
                ['wip_id' => $id],
                ['technical_doc_dependencies_file_at' => $now]
            );
        }

        //存入修改紀錄
        WipwholestatusChanges::create([
            'wip_id' => $id,
            'contract_no' => $wip->contractno,
            'facility_no' => $wip->facilityno,
            'field_name' => $field,
            'old_value' => $old_file ? $old_file->filename : null,
            'new_value' => $path->filename,
            'reason' => null,
            'applicant_id' => auth()->id() ?? 0,
            'applied_at' => $now,
            'approver_id' => null,
            'approved_at' => $now, //自動通過
            'status' => 1,
            'change_type' => 2,
        ]);

        return response()->json([
            'success' => true,
            'confirmed' => [
                'name' => "{$user->name}({$user->account_id})",
                'time' => $now->format('Y-m-d H:i'),
                'url' => route('files.download', Hashids::encode($path->id))
            ]
        ]);
    }

    //提交階段
    public function submit(Request $request, $id)
    {
        $dbWMS = DB::connection('wms_old');
        $go = $request->input('go');
        $from = $request->input('from');
        $to = $request->input('to');
        $wip = Wipwholestatus::find($id);
        if($from == '工務' && $to == '業務'){
            $mail_title = "作番大日程 合約號:{$wip->contractno} 作番號:{$wip->facilityno}，由工務提交至業務階段";
            $mail_content = "作番大日程 合約號:{$wip->contractno} 作番號:{$wip->facilityno}，由工務提交至業務階段";
            //Mail::to($user->email)->send(new WipStatusChangeMail($mail_title, $mail_content));
            if($wip->contract_type == 'A'){
                Wipwhole::goNextFlow($wip,'G','H','工務提交至業務階段');
            }else{
                //Wipwhole::goNextFlow($wip,'G','H');
            }
        }
        $status = Wipwhole::getFlowStatus($wip);
        return response()->json(['success' => true, 'status' => $status]);
    }

}
