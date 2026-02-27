<?php
/*
    外示作業
    @author Zeke
    @date 2025-07-20
*/
namespace App\Http\Controllers\External;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Spatie\Permission\Models\Role;
use App\Enums\WipwholeEnum;
use App\Actions\Common\Table;
use App\Models\User;
use App\Models\WMS\Wipwholestatus;

class OperationController extends Controller implements HasMiddleware{

    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.15001.view',    only: ['index']),
            new Middleware('permission:menu.15001.create',  only: ['create', 'store']),
            new Middleware('permission:menu.15001.edit',    only: ['edit', 'update']),
            new Middleware('permission:menu.15001.delete',  only: ['destroy']),
        ];
    }

    //列表
    public function index() {
        return view("partials.table", [
            'title' => '外示作業',
            'subtitle' => '普萊特富規格聯繫',
            'main' => 'external',
            'sub' => 'operation',
            'filter' => ['header','excel'],
            'date' => true,//日期
            'border' => true,//邊框
            'strip' => true,//斑馬紋
            'ht2' => true,//兩行
        ]);
        //return view('pages.production.wipwhole_new.wipwhole_new-index', compact('link'));
    }

    //列表資料
    public function data(Request $request) {
        [$start, $end] = Table::getRange($request);
        $dbWMS = DB::connection('wms_old');
        $dataQuery = $dbWMS->table('wipwholestatus as a')
                    ->select('a.id',//大日程id
                             'a.contractno',//合約號
                             'a.facilityno',//作番號
                             'a.custom',//客戶
                             'a.site_survey_contact_verify',//工勘確認
                             'a.site_survey_contact_verify_file',//工勘確認檔案
                             'a.contract_arrival_date',//合約到貨日
                             'a.prattford_order_date',//下單日(普萊特富)
                             'f.pre_production_date',//上海投產日
                             'f.shipping_date',//上海裝櫃日
                             'f.estimated_departure_date',//海運開船日
                             'a.estimated_shipping_schedule_date',//預計到廠日(彰濱廠)
                             'a.actual_tofactory_date',//實際到貨日(彰濱廠)
                             'a.real_contract_arrival_date',//預計出貨日
                             'a.real_arrival_date',//正式品出貨日(到工地)
                             'ar.received_status',//訂金欠款狀態
                             'g.ck1',//普萊特富確認1
                             'g.ck2',//普萊特富確認2
                             'g.ck3',//普萊特富確認3
                             DB::raw("DATE_FORMAT(g.ck1_time,'%Y-%m-%d %H:%i') as ck1_time"),
                             DB::raw("DATE_FORMAT(g.ck2_time,'%Y-%m-%d %H:%i') as ck2_time"),
                             DB::raw("DATE_FORMAT(g.ck3_time,'%Y-%m-%d %H:%i') as ck3_time"),
                             DB::raw("IFNULL(g.ot_no, '') as ot_no"),
                             DB::raw("DATE_FORMAT(shengguanok_status_file_upload_at,'%Y-%m-%d') as shengguanok_status_file_upload_at"), //出貨確認單上傳時間
                             DB::raw("DATE_FORMAT(g.creat_at,'%Y-%m-%d') as production_notice_date"), //排產通知日
                             DB::raw("IF(LOCATE('【', a.custom) > 0 OR LOCATE('[', a.custom) > 0, 'Y', 'N') AS is_boga"),//是否寶佳
                    )
                    ->leftJoin('pltf_shipment_data as f', 'f.mfg_no', '=', 'a.facilityno')
                    ->leftJoin(DB::raw("
                        (
                            SELECT creat_at, e_id, ot_no,ck1,ck2,ck3,ck1_time,ck2_time,ck3_time
                            FROM expression_confirm ec
                            WHERE ec.id IN (
                                SELECT MAX(id)
                                FROM expression_confirm
                                GROUP BY e_id
                            )
                        ) as g
                    "), 'g.e_id', '=', 'a.id')
                    ->leftJoinSub(
                        $dbWMS->table('account_receivable')
                            ->select(
                                'contract_no',
                                'facility_no',
                                DB::raw("IF(SUM(real_amount) - SUM(received_check_budget) > 0, 'Y', 'N') AS received_status")
                            )
                            ->where('state', 1)
                            ->where('refund', 0)
                            ->where('stage', '<=', 200)
                            ->groupBy('contract_no', 'facility_no'),
                        'ar',
                        function ($join) {
                            $join->on('a.contractno', '=', 'ar.contract_no')
                                ->on('a.facilityno', '=', 'ar.facility_no');
                        }
                    )
                    ->where('a.status', '=', '1') //0刪除, 1存在                  
                    ->when(!empty($start), function($query) use ($start) {
                        $query->where('a.real_contract_arrival_date', '>=', $start);
                    })
                    ->when(!empty($end), function($query) use ($end) {
                        $query->where('a.real_contract_arrival_date', '<=', $end);
                    })
                    ->orderByDesc('a.real_contract_arrival_date');
        $data = $dataQuery->get();


        

        foreach ($data as $row) {
            //工勘狀態
            $row->site_survey_status = WipwholeEnum::getSiteSurveyStatus($row->site_survey_contact_verify);
            //訂金狀況
            if ($row->is_boga == 'Y') {
                $txt = '寶佳案件';
            } else {
                if ($row->received_status == 'Y') {
                    $txt = '訂金未收齊';
                } else {
                    $txt = '訂金已收齊';
                }
            }
            $row->received_status_txt = $txt;
        }

        return response()->json($data);
    }

    //通知普萊特富
    public function send_pltf(Request $request, $wip_id) {
        $wip = Wipwholestatus::find($wip_id);
        echo $wip->facilityno;die;

        $assigners = [
            ["id" => "P0037", "name" => "谷明輝"],
            ["id" => "P0016", "name" => "周峰"]
        ];
        $page_name = "永佳捷-排產通知單";
        $tds = date("Y-m-d H:i:s");
        foreach ($assigners as $index => $assigner) {
            $user_id = $assigner['id'];
            $user_name = $assigner['name'];
            $token = OldWms::get_token($user_id, $user_name);
            $temp_formkey = md5("YD" . $user_id . $tds);            
            // 保存每個人的 temp_formkey
            $formkeys[$index] = $temp_formkey;
            // 生成 JSON 資料
            $data = json_encode(array(
                "appName" => "masada_tw", #待辦來源
                "modelName" => $page_name,    #模塊名
                "modelId" => "$temp_formkey",    #待辦唯一標識(填WMS的form_key)
                "subject" => "$page_name-$custom-$facilityno",    #標題(模塊名-客户名)
                "link" => "https://www.masada.com.tw/wms/expression-index.php?function_name=expression&token=$token&facilityno=$facilityno",    #鏈接
                "mobileLink" => "https://www.masada.com.tw/wms/expression-index.php?function_name=expression&token=$token&facilityno=$facilityno",    #移動端鏈接
                "padLink" => "https://www.masada.com.tw/wms/expression-index.php?function_name=expression&token=$token&facilityno=$facilityno",    #pad端鏈接
                "type" => 1,    #待辦類型 (1:表示審批類待辦 2:表示為通知類待辦，亦即待閲，點進去這個待閲就會消失)
                "key" => $page_name,    #關鍵字
                "param1" => "",    #參數1(待辦附加標識。功能同"關鍵字"，輔助區分不同類型的待辦)
                "param2" => "",    #參數2(待辦附加標識。功能同"關鍵字"，輔助區分不同類型的待辦)
                "targets" => "{'LoginName':'$current_assigner'}",    #待辦所屬對象
                "createTime" => "$tds",    #創建時間
                "docCreator" => "{'LoginName':'$current_assigner'}",    #待辦創建者
                "level" => 3,    #待辦優先級(如：按緊急（1）、急（2）、一般（3）)
                "extendContent" => "",        #消息內容擴展	
                "others" => ""        #擴展參數
            ));


        }


    }
    
}