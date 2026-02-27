<?php
namespace App\Actions\Common;

use Illuminate\Support\Facades\DB;
//use App\Models\WipwholestatusSiteConfirmation;
use App\Models\User;
use App\Models\InstallDailyTeam;
use App\Models\WMS\Wipwholestatus;
use App\Models\WMS\WipwholestatusPin;
use App\Enums\Area;
use App\Actions\Common\Bpm;
use Spatie\Permission\Models\Role;
use App\Services\ComboNoGenerator;
use App\Models\WMS\ContractBSignedBack;
use App\Models\WMS\Facility;
use App\Models\WMS\Schedule;
use App\Models\SiteSurveyFile;
use App\Models\OutsourcingContractDetail;

class Wipwhole
{    
    //取得大日程工務確認項
    /* public static function siteConfirmation($wip_id) {
        $wip = WipwholestatusSiteConfirmation::where('wip_id', $wip_id)
                ->select('confirmation')
                ->orderByDesc('created_at')
                ->first();
        return $wip ? $wip->confirmation : null;
    } */

    //取得繪圖人員 (暫時這樣取,之後入力就要寫入才對)
    public static function getDraftsPerson($area_no, $sales_id)
    {
        /**
         * 蔡宜錡(M0235): 北區(陳志宏+黃美月),中區, 桃竹,
         * 黃雅婷(M0095): 北區(楊勝安+黎建宏),嘉南, 南區, 宜花
         * 江玉琴(M0037): 審圖
         */
        if(in_array($area_no, ['C','T'])) { //北區
            $draftid = "M0235"; //蔡宜錡
        }else if(in_array($area_no, ['J','K','Y'])) { //桃竹
            $draftid = "M0095"; //黃雅婷
        }else if($area_no == 'N') { //北區
            if(in_array($sales_id, ['M0295','M0296'])) {//陳志宏+黃美月
                $draftid = "M0235"; //蔡宜錡
            }else if(in_array($sales_id, ['M0042','M0267'])) {//楊勝安+黎建宏
                $draftid = "M0095"; //黃雅婷
            }else{
                $draftid = "M0235"; //蔡宜錡
            }
        }else{
            $draftid = "M0235"; //蔡宜錡
        }
        $user = User::where('account_id', $draftid)->first();
        return $user;
    }
    
    //取得設計人員 (暫時這樣取,之後入力就要寫入才對)
    public static function getDesignerPerson($contract_type)
    {
        if($contract_type == 'A') { //新梯
            $designerid = "M0347"; //徐祥芳
        }else if($contract_type == 'B') { //汰改
            $designerid = "M0362"; //徐國譯
        }
        $user = User::where('account_id', $designerid)->first();
        return $user;
    }

    //取得業務人員 (暫時這樣取,之後入力就要寫入才對)
    public static function getMarketingPerson()
    {
        $marketingid = "M0438"; //楊玉如
        $user = User::where('account_id', $marketingid)->first();
        return $user;
    }

    //工勘資料上傳連結
    public static function getSiteSurveyUploadLink($wip)
    {
        // 依區域指定繪圖人員(應該改加入該地區的地區繪圖角色)
        if (in_array($wip->facility_area_no, ['N'])) { //北區
            $draftsmanid = "M0037"; //江玉琴
        }else if (in_array($wip->facility_area_no, ['T'])) { //桃竹
            $draftsmanid = "M0095"; //黃雅婷
        }else if (in_array($wip->facility_area_no, ['Y'])) { //宜花
            $draftsmanid = "M0403"; //游惠雯
        }else if (in_array($wip->facility_area_no, ['C'])) { //中區
            $draftsmanid = "M0235"; //蔡宜錡
        }else if (in_array($wip->facility_area_no, ['K'])) { //南區
            $draftsmanid = "M0095"; //黃雅婷
        }else{
            $draftsmanid = "M0095"; //黃雅婷
        }

        $draftsman = User::where('account_id', $draftsmanid)->value('name') ?? $draftsmanid;
        $salesname = User::where('account_id', $wip->salesid)->value('name') ?? $wip->salesid;
        $warehousename = User::where('account_id', $wip->warehouseid)->value('name') ?? $wip->warehouseid;

        $bpm_url_params = [
            "contractno"    => $wip->contractno,
            "facilityno"    => $wip->facilityno,
            "custom"        => $wip->custom,
            "salesid"       => $wip->salesid,
            "salesname"     => $salesname,
            "warehouseid"   => $wip->warehouseid,
            "warehousename" => $warehousename,
            "designid"      => 'M0347',
            "designname"    => '徐祥芳',
            "yewuid"        => 'M0438',
            "yewuname"      => '楊玉如',
            "draftsmanid"   => $draftsmanid,
            "draftsman"     => $draftsman,
            'contracttype'  => $wip->contract_type
        ];

        $bpm_url = "https://bpm.masada.com.tw/km/review/km_review_main/kmReviewMain.do?method=add&fdTemplateId=19385c7ec8ff9189b7e862642148ee02&s_css=default";
        foreach ($bpm_url_params as $key => $val) {
            $bpm_url .= "&" . $key . "=" . urlencode($val);
        }
        return $bpm_url;
    }

    //取得已上傳的工勘資料
    public static function getSiteSurveyContactFileFdIds($wip)
    {
        $dbBPM = DB::connection('bpm');
        $rows = $dbBPM->table('ekp_site_survey_contact_file as a')
            ->select([
                'a.fd_id',
                DB::raw("DATE_FORMAT(a.fd_shen, '%Y-%m-%d') AS fd_shen"),
                'a.fd_keMing',
                'b.doc_status',
            ])
            ->leftJoin('km_review_main as b', 'a.fd_id', '=', 'b.fd_id')
            ->where('fd_zuoFan', $wip->facilityno)
            ->where('fd_he_v1', $wip->contractno)
            ->whereIn('b.doc_status', ['20','30']) //簽核中,辦結
            ->orderByDesc('a.fd_shen')
            ->get();
        foreach($rows as $row){
            $row->link = Bpm::link($row->fd_id);
            $row->doc_status = Bpm::get_Status($row->doc_status);
        }
        return $rows;
    }

    //取得工勘附件資料(新版)
    public static function getSiteSurveyFile($wip)
    {
        $rows = SiteSurveyFile::with('approvalRequest','approvalStatus')
            ->where('wip_id', $wip->id)
            ->whereIn('approval_status', ['2','3']) //審核中,已通過
            ->orderByDesc('created_at')
            ->get();
        $result = [];
        foreach($rows as $row){
            $result[] = (object)[
                'created_date' => $row->created_at->format('Y-m-d'),
                'status' => $row->approvalStatus->status_name ?? '',
                'link' => $row->approvalRequest ? '/request/'.$row->approvalRequest->uuid : '',
            ];
        }
        return $result;
    }

    public static function getOutsourcingContract($wip)
    {
        $rows = OutsourcingContractDetail::select([
                'outsourcing_contract_details.type',
                'approval_status.status_name',
                'approval_requests.uuid',
                DB::raw("DATE_FORMAT(outsourcing_contract.created_at, '%Y-%m-%d') AS created_at"),
            ])
            ->leftJoin('outsourcing_contract', 'outsourcing_contract_details.parent_id', '=', 'outsourcing_contract.id')
            ->leftJoin('approval_status', 'outsourcing_contract.approval_status', '=', 'approval_status.id')
            ->leftJoin('approval_requests', 'outsourcing_contract.approval_requests_id', '=', 'approval_requests.id')
            ->where('wip_id', $wip->id)
            ->whereIn('outsourcing_contract.approval_status', [2, 3]) //審核中,已通過
            ->orderByDesc('outsourcing_contract.created_at')
            ->get();
        return $rows;
    }

    public static function getLastItemFromString($str) {
        // 把字串轉成陣列
        $arr = json_decode($str, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($arr) && !empty($arr)) {
            return end($arr); // 陣列取最後一個
        }

        // 如果不是 JSON 陣列，就直接回傳原字串
        return $str;
    }
    
    //出貨確認單
    /* public static function shengguanokStatusFile($wip)
    {
        //先判斷是否在新系統有上傳
        $status = Wipwholestatus::find($wip->id);
        $url = $status->shengguanokStatusFile();
        if (!empty($url)) {
            return $url;
        }        
        if (!empty($wip->shengguanok_status_file)) {
            return 'https://www.masada.com.tw/wms/'.$wip->shengguanok_status_file;
        }        
        return null;
    }  */   

    //取得工事安裝缺失修改確認單連結
    public static function repairCheckFile($wip_id)
    {
        //先判斷是否在新系統有上傳
        $status = Wipwholestatus::find($wip_id);
        $url = $status->repairCheckFile();
        if ($url) {
            return $url;
        }else{
            //回舊系統抓
            $dbWMS = DB::connection('wms_old');
            $rows = $dbWMS->table('wipwholestatus_repair_check')
                        ->where('wipwholestatus_id', $wip_id)
                        ->select('repair_check_file')
                        ->orderByDesc('repair_check_file_at')
                        ->value('repair_check_file');
            if(!$rows){
                return null;
            }
            return 'https://www.masada.com.tw/wms/'.$rows;
        }
    }

    //取得工事試車缺失修改確認單連結
    public static function repairTryrunCheckFile($wip_id)
    {
        //先判斷是否在新系統有上傳
        $status = Wipwholestatus::find($wip_id);
        $url = $status->repairTryrunCheckFile();
        if ($url) {
            return $url;
        }else{
            //回舊系統抓
            $dbWMS = DB::connection('wms_old');
            $rows = $dbWMS->table('wipwholestatus_repair_tryrun_check')
                        ->where('wipwholestatus_id', $wip_id)
                        ->orderByDesc('repair_tryrun_check_file_at')
                        ->value('repair_tryrun_check_file');
            if(!$rows){
                return null;
            }
            return 'https://www.masada.com.tw/wms/'.$rows;
        }
    }

    //取得BPM規調資料
    public static function getBpmSpec($facilityno)
    {
        $dbBPM = DB::connection('bpm');
        $row = $dbBPM->table('ekp_spec_main')
            ->where('fd_mfg_no', $facilityno)
            ->orderByDesc('fd_expect_date')
            ->value('fd_id');
        return $row;
    }

    //取得BPM工事移交申請單
    public static function getBpmConstruction($wip)
    {
        $dbBPM = DB::connection('bpm');
        $row = $dbBPM->table('ekp_construction_handover as a')
            ->leftJoin('km_review_main as b', 'a.fd_id', '=', 'b.fd_id')
            ->select('a.fd_id', 'b.doc_status') 
            ->where('a.fd_contractno', $wip->contractno)
            ->where('a.fd_facilityno', $wip->facilityno)
            ->whereIn('b.doc_status', ['20','30']) //簽核中,辦結
            ->orderByDesc('a.fd_create_date')
            ->first();//抓最新的
        return $row;
    }
    
    
    //客戶計劃圖(意匠圖)
    /* public static function customerPlanningVerifyFile($wip)
    {
        //先判斷是否在新系統有上傳
        $status = Wipwholestatus::find($wip->id);
        $url = $status->customerPlanningVerifyFile();
        if (!empty($url)) {
            return $url;
        }        
        if (!empty($wip->customer_planning_verify_file)) {
            return 'https://www.masada.com.tw/wms/'.$wip->customer_planning_verify_file;
        }        
        return null;
    } */

    //客戶計劃圖(客戶簽字)
    public static function customerPlanningVerifyFileSign($wip_id)
    {
        //先判斷是否在新系統有上傳
        $status = Wipwholestatus::find($wip_id);
        $url = $status->customerPlanningVerifyFileSign();
        if ($url) {
            return $url;
        }else{
            //回舊系統抓
            $dbWMS = DB::connection('wms_old');
            $rows = $dbWMS->table('wipwholestatus_customer_planning_verify_sign')
                        ->where('wipwholestatus_id', $wip_id)
                        ->orderByDesc('customer_planning_verify_sign_at')
                        ->value('customer_planning_verify_sign_file');
            if(!$rows){
                return null;
            }
            return 'https://www.masada.com.tw/wms/'.$rows;
        }
    }

    //客戶顏色
    /* public static function customerColorVerifyFile($wip)
    {
        //先判斷是否在新系統有上傳
        $status = Wipwholestatus::find($wip->id);
        $url = $status->customerColorVerifyFile();
        if (!empty($url)) {
            return $url;
        }        
        if (!empty($wip->customer_color_verify_file)) {
            return 'https://www.masada.com.tw/wms/'.$wip->customer_color_verify_file;
        }        
        return null;
    } */

    
    //客戶樣式
    /* public static function customerStyleVerifyFile($wip)
    {
        //先判斷是否在新系統有上傳
        $status = Wipwholestatus::find($wip->id);
        $url = $status->customerStyleVerifyFile();
        if (!empty($url)) {
            return $url;
        }        
        if (!empty($wip->customer_style_verify_file)) {
            return 'https://www.masada.com.tw/wms/'.$wip->customer_style_verify_file;
        }        
        return null;
    } */

    //工勘聯絡表
    /* public static function siteSurveyContactFormVerifyFile($wip)
    {
        //先判斷是否在新系統有上傳
        $status = Wipwholestatus::find($wip->id);
        $url = $status->siteSurveyContactFormVerifyFile();
        if (!empty($url)) {
            return $url;
        }        
        if (!empty($wip->site_survey_contact_form_verify_file)) {
            return 'https://www.masada.com.tw/wms/'.$wip->site_survey_contact_form_verify_file;
        }        
        return null;
    } */

    //規調BPM是否需要審查
    public static function getFdSubmittalData($facilityno)
    {
        $dbBPM = DB::connection('bpm');
        $row = $dbBPM->table('ekp_spec_main')
            ->where('fd_mfg_no', $facilityno)
            ->value('fd_submittal_data');
        return empty($row) ? "N" : $row;
    }

    //送審資料
    /* public static function checkFile($wip)
    {
        //先判斷是否在新系統有上傳
        $status = Wipwholestatus::find($wip->id);
        $url = $status->checkFile();
        if ($url) {
            return $url;
        }else{
            return '';
        }
    } */
    
    //營業規格
    /* public static function salesSpecVerifyFile($wip)
    {
        //先判斷是否在新系統有上傳
        $status = Wipwholestatus::find($wip->id);
        $url = $status->salesSpecVerifyFile();
        if (!empty($url)) {
            return $url;
        }        
        if (!empty($wip->sales_spec_verify_file)) {
            return 'https://www.masada.com.tw/wms/'.$wip->sales_spec_verify_file;
        }        
        return null;
    } */

    /* //官檢資料1
    public static function officialCheck1File($wip)
    {
        //先判斷是否在新系統有上傳
        $status = Wipwholestatus::find($wip->id);
        $url = $status->get_link('official_check_1_file');
        if (!empty($url)) {
            return $url;
        }        
        if (!empty($wip->official_check_1_file)) {
            return 'https://www.masada.com.tw/wms/'.$wip->official_check_1_file;
        }        
        return null;
    } */

    public static function link_wip($wip, $field)
    {
        //先判斷是否在新系統有上傳
        //$status = Wipwholestatus::find($wip->id);
        //if ($status) {
            $url = $wip->get_link($field);
            if (!empty($url)) {
                return $url;
            }
        //}
        return null;
    }

    public static function link($wip, $field)
    {
        //先判斷是否在新系統有上傳
        //$status = Wipwholestatus::find($wip->id);
        //if ($status) {
            $url = $wip->get_link($field);
            if (!empty($url)) {
                return $url;
            }
        //}

        if (!empty($wip->$field)) {
            return 'https://www.masada.com.tw/wms/'.$wip->$field;
        }        
        return null;
    }

    public static function link_pin($wip, $field)
    {
        //先判斷是否在新系統有上傳
        //$status = Wipwholestatus::find($wip->id);
        //if ($status) {
            $url = $wip->get_link($field);
            if (!empty($url)) {
                return $url;
            }
        //}
        
        if (!empty($wip->$field)) {
            return 'https://www.masada.com.tw/wms/public-wipwhole/qc/'.$wip->$field;
        }        
        return null;
    }
    
    //收款狀況
    public static function get_outstanding($wip)
    {
        if($wip->contract_type == 'A'){
            //新梯
            $outstanding = DB::connection('wms_old')
                ->table('account_receivable')
                ->selectRaw('
                    SUM(real_amount) AS total_budget,
                    SUM(received_check_budget) AS r_budget,
                    SUM(real_amount) - SUM(received_check_budget) AS outstanding
                ')
                ->where('facility_no', $wip->facilityno)
                ->where('state', 1)
                ->where('refund', 0)
                ->whereNotNull('receivable_date')
                ->whereRaw('receivable_date < CURDATE()')
                ->value('outstanding') ?? 0;
        }else{
            //汰改
            $outstanding = DB::connection('wms_old')
                ->table('account_receivable_renovate')
                ->selectRaw('
                    SUM(discount_amount) AS total_budget,
                    SUM(received_amount) AS r_budget,
                    SUM(discount_amount) - SUM(received_amount) AS outstanding
                ')
                ->where('facility_no', $wip->facilityno)
                ->where('state', 1)
                ->whereNotNull('PlanPayDate')
                ->whereRaw('PlanPayDate < CURDATE()')
                ->value('outstanding') ?? 0;
        }
        return $outstanding >0 ? number_format($outstanding) : 0;
    }

    //取得流程狀態
    public static function getFlowStatus($wip)
    {
        $dbWMS = DB::connection('wms_old');
        $flow = $dbWMS->table('flow')
                    ->select('flow_code')
                    ->where('form_id', $wip->id)
                    ->where('flow_id', $wip->contract_type=='A'?'wws01':'wws02')
                    ->pluck('flow_code')
                    ->toArray();
        //ddd($flow);
        if($wip->contract_type == 'A'){
            $lines = [
                ['G','H','Z'],
                ['A','I','B','C','D','Z'],
            ];
            //儲存個階段狀態
            $status = [];
            foreach ($lines as $line) {
                foreach ($line as $node) {
                    $status[$node] = 'X';
                }
            }

            // 先處理非 Z 節點
            foreach ($flow as $f) {
                if ($f == 'Z') continue; // Z 暫不處理

                // 找出該節點在哪條線上
                foreach ($lines as $idx_line => $line) {
                    if (($idx = array_search($f, $line)) !== false) {
                        // 標自己 now
                        $status[$f] = 'now';
                        // 標前置節點 finish
                        $prev_nodes = array_slice($line, 0, $idx);
                        foreach ($prev_nodes as $pn) {
                            $status[$pn] = 'finish'; // 直接覆蓋
                        }
                        unset($lines[$idx_line]);
                        break; 
                    }
                }
            }
            foreach ($lines as $line) {    
                foreach ($line as $pn) {
                    $status[$pn] = 'finish';
                }   
            }
            // 合併 D 和 H 狀態
            if (($status['D'] ?? '') === 'now' || ($status['H'] ?? '') === 'now') {
                $status['DH'] = 'now';
            } elseif (($status['D'] ?? '') === 'finish' || ($status['H'] ?? '') === 'finish') {
                $status['DH'] = 'finish';
            } else {
                $status['DH'] = $status['D'] ?? ($status['H'] ?? 'X');
            }
        }else{

            $lines = [
                ['A','H','Z'],
                ['B','F','C','D','E','Z'],
            ];
            //儲存個階段狀態
            $status = [];
            foreach ($lines as $line) {
                foreach ($line as $node) {
                    $status[$node] = 'X';
                }
            }

            // 先處理非 Z 節點
            foreach ($flow as $f) {
                if ($f == 'Z') continue; // Z 暫不處理

                // 找出該節點在哪條線上
                foreach ($lines as $idx_line => $line) {
                    if (($idx = array_search($f, $line)) !== false) {
                        // 標自己 now
                        $status[$f] = 'now';
                        // 標前置節點 finish
                        $prev_nodes = array_slice($line, 0, $idx);
                        foreach ($prev_nodes as $pn) {
                            $status[$pn] = 'finish'; // 直接覆蓋
                        }
                        unset($lines[$idx_line]);
                        break; 
                    }
                }
            }
            foreach ($lines as $line) {    
                foreach ($line as $pn) {
                    $status[$pn] = 'finish';
                }   
            }
            // 合併 E 和 H 狀態
            if (($status['E'] ?? '') === 'now' || ($status['H'] ?? '') === 'now') {
                $status['EH'] = 'now';
            } elseif (($status['E'] ?? '') === 'finish' || ($status['H'] ?? '') === 'finish') {
                $status['EH'] = 'finish';
            } else {
                $status['EH'] = $status['E'] ?? ($status['H'] ?? 'X');
            }

        }
        return $status;
    }

    
    public static function goNextFlow($wip, $from, $to, $content = ''){
        $dbWMS = DB::connection('wms_old');
        $flow_id = $wip->contract_type == 'A'?'wws01':'wws02';
        $dbWMS->table('flow')
            ->where('system_id', 'wws')
            ->where('flow_id', $flow_id)
            ->where('flow_code', $from)
            ->where('form_id', $wip->id)
            ->update(['flow_code' => $to]);
        $account_id = auth()->user()->account_id ?? '';
        $name = auth()->user()->name ?? '';
        $datetime = now();
        $content = "$name($account_id)_$datetime<br/>$content<br/><br/>";
        $dbWMS->table('wipwholestatus')
            ->where('id', $wip->id)
            ->update(['all_remark' => DB::raw("CONCAT('$content', IFNULL(all_remark,''))")]);
        return true;
    }

    
    //取得地區安裝試車人員選項
    public static function getWorkTeam($type, $area_no, $originalTeam=[]){
        // 取得所有地區人員
        if($type == 1){
            $users = User::whereHas('roles', function ($q) {
                $q->whereIn('name', [
                    '工事部-安裝專員',
                    '工務部-安裝專員',
                    '工事部-安裝技師助理',
                    '工務部-安裝試車專員'
                ]);
            })
                ->join('users_area as ua', 'ua.account_id', '=', 'users.account_id')
                ->select('users.*', 'ua.area_no')
                ->get();
        }else{
            $users = User::whereHas('roles', function ($q) {
                $q->whereIn('name', [
                    '工事部-試車專員',
                    '工務部-試車專員',
                    '工事部-試車助理',
                    '工務部-試車助理',
                    '工務部-安裝試車專員'
                ]);
            })
                ->join('users_area as ua', 'ua.account_id', '=', 'users.account_id')
                ->select('users.*', 'ua.area_no')
                ->get();
        }
        // 依照 area_no 分組
        $grouped = $users->groupBy('area_no');
        // 將傳進來的 area_no 排最前面
        $sorted = $grouped->sortByDesc(function ($users, $key) use ($area_no) {
            return $key == $area_no ? 1 : 0;
        });

        // 如果要轉成下拉選單格式
        $data = $sorted->map(function ($users, $area) {
            return [
                'area' => Area::txt($area),
                'users'   => $users->map(function ($u) {
                    return [
                        'id'   => $u->id,
                        'account_id'   => $u->account_id,
                        'name' => $u->name,
                    ];
                })->values(),
            ];
        })->values();

        // 加入原本的組員
        $originalIds = collect($originalTeam)->flatten()->unique()->filter()->toArray();
        //ddd($originalIds);
        if (!empty($originalIds)) {
            $originalUsers = User::whereIn('id', $originalIds)->get()->map(function ($u) {
                return [
                    'id'   => $u->id,
                    'account_id'   => $u->account_id,
                    'name' => $u->name,
                ];
            });

            // 檢查是否已存在於 data，若沒有則加進第一個地區
            if (isset($data[0])) {
                $existIds = collect($data)->pluck('users')->flatten(1)->pluck('id')->toArray();
                foreach ($originalUsers as $ou) {
                    if (!in_array($ou['id'], $existIds)) {
                        $data[0]['users']->push($ou);
                    }
                }
            }
        }
        //ddd($data);

        return $data;
    }

    //取得生產狀態
    public static function getProductionStatus($wip_id)
    {
        $dbWMS = DB::connection('wms_old');
        $status = $dbWMS->table('expression_confirm as ec')
                    ->select(
                        DB::raw('DATE_FORMAT(creat_at, "%Y-%m-%d") as creat_at'),
                        'e_id'
                        )
                    ->whereIn('ec.id', function ($query) {
                        $query->select(DB::raw('MAX(id)'))
                            ->from('expression_confirm')
                            ->groupBy('e_id');
                    })
                    ->where('e_id', $wip_id)
                    ->first();
        return $status->creat_at ?? null;
    }

    //移交時執行免保計畫
    public static function executeFreeMaintPlan($id)
    {
        $wip = Wipwholestatus::select(
            'id',
            'contractno',
            'facilityno',
            'contract_type',
            'custom',
            'weight', // 載重
            'numberofpassenger', // 人乘
            'numberofstop', // 樓停數
            'numberoffloor', // 樓層數
            'opentype', // 開門方式
            'speed', // 速度
            'facility_kind', // 設備種類
            'facility_area_no', // 設備區域別
            'address',
            'delivery_date_file',
            'free_warranty_start_time', // 免保開始月份
            'free_warranty_months', // 免保月份
            'free_warranty_months_add_month', // 免保加碼月份
            'free_warranty_owner',
            'longitude',
            'latitude',
            'delivery_date',// 移交日
            )
            ->where('status', 1)
            ->where('id', $id)
            ->first();
        
        //未填寫移交日
        if (!auth()->user()->can('wipwhole.s1') && empty($wip->delivery_date)) {
            return ['success' => false, 'message' => '未填寫移交日'];
        }
        //未上傳移交附件
        if (!auth()->user()->can('wipwhole.s1') && !$wip->files()->where('category', 'delivery_date_file')->exists()) {
            return ['success' => false, 'message' => '未上傳移交附件'];
        }        
        //免保月數0的不執行免保計畫
        if($wip->free_warranty_months == 0){
            return ['success' => true, 'message' => ''];
        }
        
        if(empty($wip->delivery_date)){
            return ['success' => true, 'message' => '移交日為空，無法建立免保計畫'];
        }
        
        //計算保養計畫起始月份 (10號含以前當月,11號起下月)
        $deliveryDay = (int)date('d', strtotime($wip->delivery_date));
        $monthOffset = $deliveryDay >= 11 ? '+1 month' : '';
        $startMonth = date('Y-m', strtotime($wip->delivery_date . ' ' . $monthOffset));

        // 更新免保開始月份
        Wipwholestatus::where('id', $id)->update([
            'free_warranty_start_time' => $startMonth
        ]);


        $totalMonths = $wip->free_warranty_months + ($wip->free_warranty_months_add_month ?? 0);
        $start = date('Y-m-01', strtotime($wip->delivery_date . ' ' . $monthOffset));
        $end = date('Y-m-d', strtotime("+{$totalMonths} months", strtotime($start)));

        $role = Role::findByName('營銷處-處長');
        $allManagers = $role->users;
        $area_manager = $allManagers->where('area_no', $wip->facility_area_no)->first();

        $define = $wip->contract_type == 'A' ? 'M' : 'T';
        $comboType = 'em';
        // 取得保養行程
        $generator = ComboNoGenerator::create(
            $comboType,
            $start,
            $end
        );
        $schedules = $generator->generate();
        
        try {
            $contactB =  ContractBSignedBack::updateOrCreate(
                [
                    'contract_no' => $wip->contractno,
                    'contract_kind' => '5',
                    'contract_type' => 'A',
                ],
                [
                    'company' => $wip->custom,
                    'salesperson' => $area_manager->account_id,
                    'contract_start_date' => $start,
                    'contract_end_date' => $end,
                    'area' => $wip->facility_area_no,
                    'address' => $wip->address,
                    'signing_date' => $start,
                    'total_price' => 0,
                    'created_at' => now(),
                    'created_by' => 'system',
                    'updated_at' => now(),
                    'updated_by' => 'system',
                ]
            );
            
            $facility = Facility::updateOrCreate(
                [
                    'contractno' => $wip->contractno,
                    'facilityno' => $wip->facilityno,
                    'define' => $define
                ],
                [
                    'brand' => '23',
                    'customerid' => $wip->contractno,
                    'weight' => $wip->weight,
                    'numberofpassenger' => $wip->numberofpassenger,
                    'numberofstop' => $wip->numberofstop,
                    'numberoffloor' => $wip->numberoffloor,
                    'opentype' => $wip->opentype,
                    'speed' => $wip->speed,
                    'facility_kind' => $wip->facility_kind,
                    'area' => $wip->facility_area_no,
                    'address' => $wip->address,
                    'repairtype' => 'A',
                    'maintainance' => 'A',
                    'creater' => 'system',
                    'create_at' => now(),
                    'maintainance_times' => 'em',
                    'updated_at' => now(),
                    'latitude' => $wip->latitude,
                    'longitude' => $wip->longitude,
                ]
            );
            
            // 新增保養計畫
            foreach ($schedules as $schedule) {
                $code = $schedule['code'];
                $schedule_date = $schedule['date'];
                Schedule::updateOrCreate(
                    [
                        'contractno' => $wip->contractno,
                        'facilityno' => $wip->facilityno,
                        'combono' => $code,
                        'duedate' => $schedule_date,
                    ],
                    [
                        'creater' => 'system',
                        'create_at' => now(),
                    ]
                );
            }
            
            return ['success' => true, 'message' => '免保計畫建立成功'];
            
        } catch (\Exception $e) {
            return ['success' => false, 'message' => '建立失敗: ' . $e->getMessage()];
        }
    }


}