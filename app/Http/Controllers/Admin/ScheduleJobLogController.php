<?php
/*
    自動排程紀錄 Controller
    @author Eric
    @date 2026-01-20
*/

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Models\ScheduleJobLog;
use App\Actions\Common\Table;
use Carbon\Carbon;
use App\Models\User;

class ScheduleJobLogController extends Controller /* implements HasMiddleware */
{

    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.1014.view',    only: ['index', 'data']),
            new Middleware('permission:menu.1014.create',  only: ['create', 'store']),
            new Middleware('permission:menu.1014.edit',    only: ['edit', 'update']),
            new Middleware('permission:menu.1014.delete',  only: ['destroy']),
        ];
    }

    //列表
    public function index()
    {
        return view("partials.table", [
            'title' => '自動排程紀錄',
            'main' => 'admin',
            'sub' => 'schedule_job_log',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            'date' => true,
        ]);
    }

    //列表資料
    public function data(Request $request)
    {
        [$start, $end] = Table::getRange($request);

        $startAt = Carbon::parse($start)->startOfDay();
        $endAt   = Carbon::parse($end)->endOfDay();

        // 使用 leftJoin 對應 updated_by
        $data = ScheduleJobLog::leftJoin('users as u', 'schedule_job_logs.updated_by', '=', 'u.id')
            ->select([
                'schedule_job_logs.*',
                'u.id as updated_by_id',
                'u.name as updated_by_name',
                'u.account_id as updated_by_account_id',
            ])
            ->whereBetween('schedule_job_logs.created_at', [$startAt, $endAt])
            ->orderBy('schedule_job_logs.created_at', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'id'                       => $item->id,
                    'job_key'                  => $item->job_key,
                    'host'                     => $item->host,
                    'job_name'                 => $item->job_name,
                    'status'                   => $item->status,
                    'message'                  => $item->message,
                    'retried'                  => $item->retried,
                    'retried_at'               => optional($item->retried_at)->format('Y-m-d H:i:s'),
                    'updated_by_id'            => $item->updated_by_id,
                    'updated_by_name'          => $item->updated_by_name,
                    'updated_by_account_id'   => $item->updated_by_account_id,
                    'updated_at'               => optional($item->updated_at)->format('Y-m-d H:i:s'),
                    'exception'                => $item->exception,
                    'started_at'               => optional($item->started_at)->format('Y-m-d H:i:s'),
                    'finished_at'              => optional($item->finished_at)->format('Y-m-d H:i:s'),
                    'created_at'               => optional($item->created_at)->format('Y-m-d H:i:s'),
                    'handle_status'            => $item->handle_status,
                ];
            });

        return response()->json($data);
    }



    // 編輯處理
    public function editScheduleJobLog($id)
    {
        $data = $this->getFormData($id);
        return view('pages.admin.schedule_job_log.schedule_job_log-edit', $data);
    }

    // 取得單筆資料 + 選單資料
    private function getFormData($id = null)
    {
        $schedule_job_log = ScheduleJobLog::select([
            'schedule_job_logs.*',
            'u.id as updated_by_id',
            'u.name as updated_by_name',
            'u.account_id as updated_by_account_id',
        ])
            ->leftJoin('users as u', 'schedule_job_logs.updated_by', '=', 'u.id')
            ->where('schedule_job_logs.id', $id)
            ->first();

        // 格式化時間
        if ($schedule_job_log) {
            $schedule_job_log->started_at  = $schedule_job_log->started_at ? Carbon::parse($schedule_job_log->started_at)->format('Y-m-d H:i:s') : null;
            $schedule_job_log->finished_at = $schedule_job_log->finished_at ? Carbon::parse($schedule_job_log->finished_at)->format('Y-m-d H:i:s') : null;
            $schedule_job_log->retried_at  = $schedule_job_log->retried_at ? Carbon::parse($schedule_job_log->retried_at)->format('Y-m-d H:i:s') : null;
            $schedule_job_log->created_at  = $schedule_job_log->created_at ? Carbon::parse($schedule_job_log->created_at)->format('Y-m-d H:i:s') : null;
            $schedule_job_log->updated_at  = $schedule_job_log->updated_at ? Carbon::parse($schedule_job_log->updated_at)->format('Y-m-d H:i:s') : null;
        }

        return [
            'readonly' => (bool) (
                $schedule_job_log &&
                $schedule_job_log->handle_status === 'handled'
            ), // 已處理則唯讀
            'data' => $schedule_job_log,
        ];
    }

    //新增
    public function create() {}


    // 儲存 新增/編輯處理
    public function store(Request $request)
    {
        // ddd($request->all());
        $id = $request->input('id');
        $message = $request->input('message');
        $is_retried = $request->input('retried'); // checkbox 勾選 1 或 null
        $retried_at = $request->input('retried_at');   // 重啟時間
        $handle_status = $request->input('handle_status'); // 處理狀態
        $schedule_job_log = ScheduleJobLog::findOrFail($id);

        // 更新處理訊息
        $schedule_job_log->message = $message;
        // 更新處理狀態
        $schedule_job_log->handle_status = $handle_status;

        // 更新重啟欄位（如果勾選）
        if ($is_retried) {
            $schedule_job_log->retried = 1;

            // 如果有輸入重啟時間就更新
            $schedule_job_log->retried_at = $retried_at
                ? Carbon::parse($retried_at)->format('Y-m-d H:i:s')
                : now();
        }

        // 更新最後修改人員
        $schedule_job_log->updated_by = Auth::id();
        $schedule_job_log->save();

        return response()->json([
            'success' => true,
            'message' => '更新成功',
        ]);
    }


    //編輯
    public function edit($id) {}

    // 更新 編輯處理
    public function update(Request $request, $id) {}
}
