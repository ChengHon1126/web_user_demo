<?php
/*
    工務日報
    @author Zeke
    @date 2025-10-02
*/

namespace App\Http\Controllers\Works;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Actions\Common\Table;
use App\Models\InstallDailyLog;
use App\Models\User;


class WorkReportController extends Controller implements HasMiddleware
{
    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.6002.view',    only: ['index']),
            new Middleware('permission:menu.6002.create',  only: ['create', 'store']),
            new Middleware('permission:menu.6002.edit',    only: ['edit', 'update']),
            new Middleware('permission:menu.6002.delete',  only: ['destroy']),
        ];
    }

    //列表
    public function index()
    {
        /* $users = User::getAllUsers();
        ddd($users); */
        return view("partials.table", [
            'title' => '工務日報', //
            'main' => 'works',
            'sub' => 'work_report',
            'filter' => ['header','excel'],
            'date' => true,//日期
            'border' => true,//邊框
            'strip' => true,//斑馬紋
        ]);
    }

    //列表資料
    public function data(Request $request)
    {
        [$start, $end] = Table::getRange($request);
        $dbBPM = DB::connection('bpm');
        $dbT8 = DB::connection('t8_online');
        $users = User::getAllUsers();
        //ddd($users);

        //工勘工進日報表
        $log1 = $dbBPM->table('ekp_daily_report_con as a')
            ->select(
                'd.fd_no',//工號
                DB::raw('SUM(b.fd_hours) as daily_hours'),//工時
                //'b.fd_hours',//工時
            )
            ->leftJoin('ekp_daily_report_con_ds as b', 'b.fd_parent_id', '=', 'a.fd_id')
            ->leftJoin('km_review_main as c', 'c.fd_id', '=', 'a.fd_id')
            ->leftJoin('sys_org_element as d', 'd.fd_id', '=', 'a.fd_userid')
            ->whereNotIn('c.doc_status', ['00','11'])//排除
            ->when(!empty($start), function ($query) use ($start) {
                $query->where('a.fd_create_at', '>=', $start);
            })
            ->when(!empty($end), function ($query) use ($end) {
                $query->where('a.fd_create_at', '<=', $end);
            })
            ->groupBy('a.fd_userid')
            ->get()
            ->toArray();
        //ddd($log1);

        //裝試機汰改日誌
        $log2 = $dbBPM->table('ekp_install_tryrun_renovate as a')
            ->select(
                'd.fd_no',//工號
                DB::raw('SUM(b.fd_install_hours) as install_hours'),//工時
                DB::raw('SUM(b.fd_tryrun_hours) as tryrun_hours'),//工時
                DB::raw('SUM(IFNULL(fd_other_hours, 0) + IFNULL(fd_other_hours2, 0)) as other_hours'),//工時
            )
            ->leftJoin('ekp_install_tryrun_renovate_ds as b', 'b.fd_parent_id', '=', 'a.fd_id')
            ->leftJoin('km_review_main as c', 'c.fd_id', '=', 'a.fd_id')
            ->leftJoin('sys_org_element as d', 'd.fd_id', '=', 'a.fd_worker')
            ->whereNotIn('c.doc_status', ['00','11'])//排除
            ->when(!empty($start), function ($query) use ($start) {
                $query->where('a.fd_date', '>=', $start);
            })
            ->when(!empty($end), function ($query) use ($end) {
                $query->where('a.fd_date', '<=', $end);
            })
            ->groupBy('a.fd_worker')
            ->get()
            ->toArray();
        //ddd($log2);
        
        //專案日報表
        $log3 = $dbBPM->table('ekp_businessDailyReportMaster as a')
            ->select(
                'd.fd_no',//工號
                DB::raw('SUM(b.fd_businessHour) as business_hour'),//工時
            )
            ->leftJoin('ekp_businessDailyReportDetail as b', 'b.fd_parent_id', '=', 'a.fd_id')
            ->leftJoin('km_review_main as c', 'c.fd_id', '=', 'a.fd_id')
            ->leftJoin('sys_org_element as d', 'd.fd_id', '=', 'a.fd_submitUser')
            ->whereNotIn('c.doc_status', ['00','11'])//排除
            ->when(!empty($start), function ($query) use ($start) {
                $query->where('a.fd_submitDate', '>=', $start);
            })
            ->when(!empty($end), function ($query) use ($end) {
                $query->where('a.fd_submitDate', '<=', $end);
            })
            ->groupBy('a.fd_submitUser')
            ->get()
            ->toArray();

            
        // 取得所有 fd_no
        $fdNos = collect([$log1, $log2, $log3])
            ->flatMap(function ($log) {
                return collect($log)->pluck('fd_no');
            })
            ->unique()
            ->filter()
            ->values()
            ->all();
        $WorkHours = collect();
        if (!empty($fdNos)) {
            $start_date = date('Ymd', strtotime($start));
            $end_date = date('Ymd', strtotime($end));
            $WorkHours = $dbT8->table('hrmChkAtt as a')
                ->select([
                    'a.PersonId as fd_no',
                    DB::raw("SUM(
                        ISNULL(
                            ROUND(
                                CAST(ABS(DATEDIFF(MINUTE, 
                                    CONVERT(DATETIME, STUFF(STUFF(a.OTETime, 5, 0, ':'), 3, 0, ':')), 
                                    CONVERT(DATETIME, STUFF(STUFF(a.OTBTime, 5, 0, ':'), 3, 0, ':'))
                                )) AS DECIMAL(5,2)) / 60.0 * 2, 0
                            ) / 2.0,
                        0
                    ) + 8
                    ) AS total_work_hours")
                ])
                ->whereIn('a.PersonId', $fdNos)
                ->whereRaw("ISDATE(STUFF(STUFF(a.OTETime,5,0,':'),3,0,':')) = 1")
                ->whereRaw("ISDATE(STUFF(STUFF(a.OTBTime,5,0,':'),3,0,':')) = 1")
                ->where('a.OnDutyTime', '!=', '-1')
                ->where('a.OffDutyTime', '!=', '-1')
                ->whereBetween('a.ChkDate', [$start_date, $end_date])
                ->groupBy('a.PersonId')
                ->get()
                ->keyBy('fd_no');
        }
        //ddd($WorkHours);

        //合併資料
        $log1 = collect($log1)->keyBy('fd_no');
        $log2 = collect($log2)->keyBy('fd_no');
        $log3 = collect($log3)->keyBy('fd_no');
        $data = $log1
            ->union($log2)
            ->union($log3) // 先把 key 合起來
            ->map(function ($item, $fd_no) use ($log1, $log2, $log3, $users, $WorkHours) {
                $daily_hours = (int)($log1[$fd_no]->daily_hours ?? 0);
                $install_hours = (int)($log2[$fd_no]->install_hours ?? 0);
                $tryrun_hours = (int)($log2[$fd_no]->tryrun_hours ?? 0);
                $other_hours = (int)($log2[$fd_no]->other_hours ?? 0);
                $business_hours = (int)($log3[$fd_no]->business_hour ?? 0);
                return [
                    'name'             => $users[$fd_no]['name'] ?? '', //姓名
                    'account_id'       => $fd_no,//工號
                    'post_name'        => $users[$fd_no]['post_name'] ?? '', //職稱
                    'department_name'  => $users[$fd_no]['dept_name'] ?? '', //部門
                    'area_name'        => $users[$fd_no]['area_name'] ?? '', //區域
                    'daily_hours'      => $daily_hours,
                    'install_hours'    => $install_hours,
                    'tryrun_hours'     => $tryrun_hours,
                    'business_hours'   => $business_hours + $other_hours,
                    'total_hours'      => $install_hours + $tryrun_hours + $other_hours + $business_hours,
                    'hour2'            => $daily_hours + $install_hours + $tryrun_hours,
                    'hour3'            => round($WorkHours[$fd_no]->total_work_hours ?? 0),
                ];
            })
            ->sortBy('account_id') // 依照工號排序
            ->values()
            ->toArray();

        return response()->json($data);
    }

    //列表資料
    public function show(Request $request)
    {
        return view("pages.works.work_report.show", [
            'title' => '工務日報明細', //
            'account_id' => $request->input('account_id'),
            'start' => $request->input('start'),
            'end' => $request->input('end'),
        ]);
    }

    public function showData(Request $request)
    {
        $account_id = $request->input('account_id');
        $start = $request->input('start');
        $end = $request->input('end');
        $dbBPM = DB::connection('bpm');
        ddd($account_id, $start, $end);

        //工勘工進日報表
        /* $log1 = $dbBPM->table('ekp_daily_report_con as a')
            ->select(
                'a.fd_create_at as date',//日期
                'a.fd_project_name as project_name',//專案名稱
                'a.fd_work_content as work_content',//工作內容
                DB::raw('SUM(b.fd_hours) as hours'),//工時
            )
            ->leftJoin('ekp_daily_report_con_ds as b', 'b.fd_parent_id', '=', 'a.fd_id')
            ->leftJoin('km_review_main as c', 'c.fd_id', '=', 'a.fd_id')
            ->whereNotIn('c.doc_status', ['00','11'])//排除
            ->where('d.fd_no', $account_id)
            ->when(!empty($start), function ($query) use ($start) {
                $query->where('a.fd_create_at', '>=', $start);
            })
            ->when(!empty($end), function ($query) use ($end) {
                $query->where('a.fd_create_at', '<=', $end);
            })
            ->groupBy('a.fd_id')
            ->get()
            ->toArray();
        return response()->json($log1); */
    }
}
