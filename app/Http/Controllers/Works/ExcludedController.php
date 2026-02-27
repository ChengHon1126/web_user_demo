<?php
/*
    除外工程明細
    @author Zeke
    @date 2025-10-16
*/
namespace App\Http\Controllers\Works;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use App\Actions\Common\Table;
use App\Actions\Common\Bpm;
use App\Enums\Area;

class ExcludedController extends Controller implements HasMiddleware{

    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.6007.view',    only: ['index', 'data']),
            /* new Middleware('permission:menu.6007.create',  only: ['create', 'store']),
            new Middleware('permission:menu.6007.edit',    only: ['edit', 'update']),
            new Middleware('permission:menu.6007.delete',  only: ['destroy']), */
        ];
    }

    //列表
    public function index() {
        return view("partials.table", [
            'title' => '除外工程明細',
            'main' => 'works',
            'sub' => 'excluded',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'create' => '除外工程申請單',
            'date' => true,//日期
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => false,
            'nsort' => true,
            'ht2' => true,//兩行
        ]);
    }

    //列表資料
    public function data(Request $request) {
        [$start, $end] = Table::getRange($request);
        $dbBPM = DB::connection('bpm');
        $dbWMS = DB::connection('wms_old');
        $dataQuery = $dbBPM->table('ekp_excluded_works as a')
                    ->leftJoin('ekp_excluded_works_details as k', 'k.fd_parent_id', '=', 'a.fd_id')
                    ->leftJoin(DB::raw("(
                            SELECT DISTINCT fd_id,doc_status,doc_creator_id
                            FROM km_review_main
                            WHERE doc_status IN ('00','10','11','20','30','40')
                            AND fd_template_id = '".Bpm::getTemplateId('除外工程申請單')."'
                        ) as c"), 'a.fd_id', '=', 'c.fd_id')
                    ->leftJoin('sys_org_element as d', 'd.fd_id', '=', 'a.fd_ren')
                    ->leftJoin('sys_org_element as e', 'e.fd_id', '=', 'c.doc_creator_id')
                    ->select(
                        'a.fd_id',
                        'a.fd_di',//地點
                        'a.fd_zuoFan123',//作番號
                        DB::raw("CASE a.fd_shenShang_BaoWaiBao
                            WHEN 'I' THEN '內包'
                            WHEN 'O' THEN '外包'
                            ELSE ''
                        END AS fd_shenShang_BaoWaiBao"),//狀態
                        'a.fd_3d3b68204ca2aa_text',//申請廠商
                        'a.fd_keMing',//客戶名稱
                        DB::raw("DATE(a.fd_shengRiQi) as fd_shengRiQi"),//發生日期
                        DB::raw("CASE a.fd__v1
                            WHEN 'A' THEN '安裝'
                            WHEN 'B' THEN '試車'
                            ELSE ''
                        END AS fd__v1"),//類別
                        'd.fd_name as fd_ren',//會簽人員
                        DB::raw("GROUP_CONCAT(
                            CASE k.fd_mingRong2
                                WHEN 'A' THEN '配合打石'
                                WHEN 'C' THEN '有費估價'
                                WHEN 'D' THEN '教育'
                                WHEN 'E' THEN '耽工'
                                WHEN 'F' THEN '附屬監控設備'
                                WHEN 'G' THEN '追加切托架'
                                WHEN 'H' THEN '旅途'
                                WHEN 'I' THEN '拆保護紙'
                                WHEN 'J' THEN '追加托架'
                                WHEN 'K' THEN '正式部品切換'
                                WHEN 'L' THEN '配合業主(非裝試)'
                                WHEN 'Z' THEN '其他'
                                ELSE k.fd_mingRong2
                            END ORDER BY k.fd_id SEPARATOR ', '
                        ) as fd_mingRong2"),//明細內容
                        DB::raw("GROUP_CONCAT(k.fd_mingRong_QiTa ORDER BY k.fd_id SEPARATOR ', ') as fd_mingRong_QiTa"),//其他明細內容
                        DB::raw("GROUP_CONCAT(k.fd_gong ORDER BY k.fd_id SEPARATOR ', ') as fd_gong"),//預計工時
                        DB::raw("GROUP_CONCAT(k.fd_jin ORDER BY k.fd_id SEPARATOR ', ') as fd_jin"),//預計金額
                        DB::raw("GROUP_CONCAT(
                            CASE k.fd_type
                                WHEN 'A' THEN '工務'
                                WHEN 'B' THEN '品保'
                                ELSE k.fd_type
                            END ORDER BY k.fd_id SEPARATOR ', '
                        ) as fd_type"),//種類
                        DB::raw("GROUP_CONCAT(k.fd_sq_no ORDER BY k.fd_id SEPARATOR ', ') as fd_sq_no"),//對策編號
                        DB::raw("CASE c.doc_status
                            WHEN '00' THEN '廢棄'
                            WHEN '10' THEN '草稿'
                            WHEN '11' THEN '駁回'
                            WHEN '20' THEN '簽核中'
                            WHEN '30' THEN '辦結'
                            ELSE ''
                        END AS doc_status"),//流程狀態
                        'e.fd_name as fd_applicant',//申請人
                        DB::raw("DATE(a.fd_tianBiao) as fd_tianBiao"),//填表日期
                    )
                    ->groupBy(
                        'a.fd_id',
                    )
                    ->when(!empty($start), function($query) use ($start) {
                        $query->whereRaw('DATE(a.fd_tianBiao) >= ?', [$start]);
                    })
                    ->when(!empty($end), function($query) use ($end) {
                        $query->whereRaw('DATE(a.fd_tianBiao) <= ?', [$end]);
                    })
                    //->whereIn('c.doc_status', ['10','11','20','30'])
                    ->orderBy('a.fd_id', 'desc');
        /* $user = auth()->user();
        $deprt_name = $user->getDepartmentName();
        $userArea = $user->areas->pluck('area_no')->toArray();
        if ($userArea) {
            //如果有區域權限，則只顯示該區域的資料
            $dataQuery->whereIn('a.fd_area_no', $userArea);
        } */
        $data = $dataQuery->get();
        return response()->json($data);
    }

    
        
}