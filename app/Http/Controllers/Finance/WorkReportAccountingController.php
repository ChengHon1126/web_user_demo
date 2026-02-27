<?php

namespace App\Http\Controllers\Finance;

use App\Actions\Common\Table;
use App\Http\Controllers\Controller;
use App\Models\T8\ComPerson;
use App\Services\WorkReportService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class WorkReportAccountingController extends Controller implements HasMiddleware
{
    public const MENU_CODE = 'menu.11005.';

    public static function middleware(): array
    {
        return [
            new Middleware('permission:' . self::MENU_CODE . 'view',    only: ['index']),

        ];
    }
    public function __construct(
        private WorkReportService $workReportService
    ) {}
    //列表
    public function index()
    {
        return view("partials.table", [
            'title' => '工務日報(會計用)',
            'stitle' => '工務日報(會計用)',
            'main' => 'finance',
            'sub' => 'work_report_accounting',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            'date' => true,
            // 'dataType' => [
            //     'All' => '全部',
            //     'A' => '未安排保養員',
            //     'B' => '離職保養員',
            //     'C' => '未保養',
            //     'D' => '已保養',
            //     'E' => '已保養未上傳照片',
            // ], //資料類型
        ]);
    }
    public function data(Request $request)
    {
        [$start, $end] = Table::getRange($request);
        $dataType = $request->input('dataType', 'All');
        $user = auth()->user();

        $all_permission = $user->getAllPermissions()->filter(function ($item) {
            return $item->name === self::MENU_CODE . 'all_area';
        })->count() > 0;

        $installTry = $this->workReportService->getDailyWorkData($start, $end);
        if ($start >= '2025-09-01') {
            $installTry_v2 = $this->workReportService->getDailyWorkDataV2($start, $end);
            // 合併兩個結果集
        }
        $workReport = $this->workReportService->getEkpDailyReportCon($start, $end);
        $projectReport = $this->workReportService->getProjectDaily($start, $end);

        $installTryUserIds = $installTry->pluck('user.fd_no')->filter()->unique()->toArray();
        $workReportUserIds = $workReport->pluck('user.fd_no')->filter()->unique();
        $projectReportUserIds = $projectReport->pluck('user.fd_no')->filter()->unique();

        $allUserIds = $projectReportUserIds->merge($installTryUserIds)->merge($workReportUserIds);

        if ($installTry_v2) {
            $installTry_v2UserIds = $installTry_v2->pluck('creator.account_id')->filter()->unique();
            $allUserIds = $allUserIds->merge($installTry_v2UserIds);
        }

        $results = [];

        $departments = ComPerson::with([
            'comDepartment' => function ($query) {
                $query->select('DeptId', 'DeptName');
            },
            'comPost' => function ($query) {
                $query->select('PostId', 'PostName');
            }
        ])
            ->select('PersonId', 'DeptId', 'PostId')
            ->whereIn('PersonId', $allUserIds)
            ->get()
            ->keyBy('PersonId');
        if ($installTry_v2) {
            foreach ($installTry_v2 as $data) {
                $user = $data->creator;
                $user_id = $user ? $user->account_id : null;
                $depart = $user_id ? $departments->get($user_id) : null;

                $results[] = [
                    'date' => date('Y-m-d', strtotime($data->apply_date)),
                    'user_id' => $user_id,
                    'user_name' => $user ? $user->name : '',
                    'depart_name' => $depart && $depart->comDepartment ? $depart->comDepartment->DeptName : '',
                    'role_name' => $depart && $depart->comPost ? $depart->comPost->PostName : '',
                    'facilityno' => $data->facility_no,
                    'report_type' => '裝試機汰改日誌',
                    'report_code' => $data->stage,
                    'work_type' => $this->workReportService->v2_stage_arr[$data->stage] ?? '',
                    'work_hour' => $data->hours,
                ];
            }
        }
        foreach ($installTry as $data) {
            $user = $data->user;
            $user_id = $user ? $user->fd_no : null;
            $depart = $user_id ? $departments->get($user_id) : null;

            $results[] = [
                'date' => date('Y-m-d', strtotime($data->fd_date)),
                'user_id' => $user_id,
                'user_name' => $user ? $user->fd_name : '',
                'depart_name' => $depart && $depart->comDepartment ? $depart->comDepartment->DeptName : '',
                'role_name' => $depart && $depart->comPost ? $depart->comPost->PostName : '',
                'facilityno' => $data->fd_facilityno,
                'report_type' => '裝試機汰改日誌',
                'report_code' => $data->fd_install_content ?? $data->fd_tryrun_content,
                'work_type' => $data->fd_class,
                'work_hour' => $data->fd_install_hours ?? $data->fd_tryrun_hours,
            ];
        }
        // ddd($installTry);

        foreach ($workReport as $data) {
            $user = $data->user;
            $user_id = $user ? $user->fd_no : null;
            $depart = $user_id ? $departments->get($user_id) : null;
            $results[] = [
                'date' => date('Y-m-d', strtotime($data->fd_create_at)),
                'user_id' => $user_id,
                'user_name' => $user ? $user->fd_name : '',
                'depart_name' => $depart && $depart->comDepartment ? $depart->comDepartment->DeptName : '',
                'role_name' => $depart && $depart->comPost ? $depart->comPost->PostName : '',
                'facilityno' => $data->fd_facilityno,
                'report_type' => '工堪工進	',
                'report_code' => $data->fd_work_no,
                'work_type' => $data->item_no,
                'work_hour' => $data->fd_hours,
            ];
        }

        foreach ($projectReport as $data) {
            $user = $data->user;
            $user_id = $user ? $user->fd_no : null;
            $depart = $user_id ? $departments->get($user_id) : null;
            $results[] = [
                'date' => date('Y-m-d', strtotime($data->fd_submitDate)),
                'user_id' => $user_id,
                'user_name' => $user ? $user->fd_name : '',
                'depart_name' => $depart && $depart->comDepartment ? $depart->comDepartment->DeptName : '',
                'role_name' => $depart && $depart->comPost ? $depart->comPost->PostName : '',
                'facilityno' => $data->fd_facilityno,
                'report_type' => '專案支援工作日報表',
                'report_code' => $data->fd_reportID,
                'work_type' => $data->report_item_name,
                'work_hour' => $data->fd_businessHour,
            ];
        }
        return response()->json($results);
    }
}
