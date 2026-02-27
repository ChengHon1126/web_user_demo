<?php
/*
    資訊需求單統計 Controller
    @author Eric
    @date 2026-01-30
*/

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Actions\Common\Table;
use Carbon\Carbon;
use App\Models\User;
use App\Models\ApprovalRequest;
use App\Models\ApprovalAssignment;
use App\Models\ApprovalStatus;
use App\Models\T8Person;

class InformationRequestFormController extends Controller /* implements HasMiddleware */
{
    // 暫存資訊人員清單 ["MXXXX","MXXXX",...]
    private $informationUsers = [];
    private $informationUserIds = [];

    // 資訊需求單範本ID
    private $templateId = '18c34be09930b0b3037b6934cbf9a345';

    //權限
    public static function middleware(): array
    {
        return [
            // new Middleware('permission:menu.1014.view',    only: ['index', 'data']),
            // new Middleware('permission:menu.1014.create',  only: ['create', 'store']),
            // new Middleware('permission:menu.1014.edit',    only: ['edit', 'update']),
            // new Middleware('permission:menu.1014.delete',  only: ['destroy']),
        ];
    }

    //列表
    public function index()
    {
        return view("partials.table", [
            'title' => '資訊需求單統計',
            'main' => 'admin',
            'sub' => 'information_request_form',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'toolbars' => 'pages/admin/information_request_form/information_request_form-toolbar',
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            'date' => true,
        ]);
    }

    // 取得當前資訊人員清單
    private function getInformationUsers()
    {
        return T8Person::where('dept_id', 'A203')
            ->whereNull('dimission_date') // 未離職
            ->select('person_id', 'person_name')
            ->get()
            ->toArray();
    }

    // 列表資料
    public function data(Request $request)
    {
        // 排除資訊協理
        // $excludedUsers = ['陳南宏'];
        $this->informationUsers = $this->getInformationUsers();
        // 取出所有 person_id
        $this->informationUserIds = collect($this->informationUsers)
            ->pluck('person_id')
            ->toArray();

        [$start, $end] = Table::getRange($request);
        $startAt = Carbon::parse($start)->startOfDay();
        $endAt   = Carbon::parse($end)->endOfDay();

        // 取得待辦與已辦資料
        $signData =  $this->getTodo('pending', $startAt, $endAt);
        $done = $this->getTodo('done', $startAt, $endAt);

        // 合併並排序
        $data = $signData->merge($done)->sortByDesc('sort_time')->values();

        // 排除特定使用者
        // $data = collect($data)
        //     ->reject(fn($row) => in_array($row['it_name'] ?? null, $excludedUsers))
        //     ->values();

        return response()->json($data);
    }

    // 待辦 / 已辦 資料（日期查詢）
    private function getTodo(string $type, Carbon $startAt, Carbon $endAt)
    {

        $status = ApprovalStatus::pluck('status_name', 'id')->toArray();
        $dbBPM  = DB::connection('bpm');
        $users  = User::getAllUsersWithDepartment()->toArray();

        // 取最新 workitem
        $sub = $dbBPM->table('lbpm_workitem')
            ->select(DB::raw('fd_process_id, MAX(fd_id) as max_id'))
            ->groupBy('fd_process_id');

        // ===== 共用 select =====
        $query = null;

        if ($type === 'pending') {
            $query = $dbBPM->table('sys_notify_todo as a')
                ->select(
                    'a.fd_id',
                    DB::raw("DATE_FORMAT(a.fd_create_time, '%Y-%m-%d %H:%i:%s') as sort_time"),
                    'c.doc_subject',
                    'a.fd_subject',
                    'f.fd_no as account_id',
                    'f.fd_name as name',
                    't.fd_name as cate',
                    'a.fd_model_name',
                    'a.fd_app_name',
                    'd.fd_urgency',
                    'a.star',
                    'd.fd_start_date',
                    'a.fd_create_time',
                    DB::raw("DATE_FORMAT(m.doc_create_time, '%Y-%m-%d') as doc_create_time"),
                    DB::raw("DATE_FORMAT(d.fd_start_date, '%Y-%m-%d') as start_date"),
                    // DB::raw("DATE_FORMAT(a.fd_create_time, '%Y-%m-%d') as start_date2"),
                    DB::raw("DATE_FORMAT(m.doc_create_time, '%Y-%m-%d') as start_date2"),
                    DB::raw("
                        CASE c.doc_status
                            WHEN '00' THEN 5
                            WHEN '10' THEN 0
                            WHEN '11' THEN 4
                            WHEN '20' THEN 2
                            WHEN '30' THEN 3
                            WHEN '40' THEN 5
                        END AS status
                    "),
                    'e.fd_no'
                )
                ->leftJoin('sys_notify_todotarget as b', 'b.fd_todoid', '=', 'a.fd_id')
                ->leftJoin('sys_org_element as e', 'e.fd_id', '=', 'b.fd_orgid')
                ->leftJoin('lbpm_process as c', 'c.fd_id', '=', 'a.fd_model_id')
                ->leftJoinSub($sub, 'sub', fn($join) => $join->on('sub.fd_process_id', '=', 'c.fd_id'))
                ->leftJoin('lbpm_workitem as d', 'd.fd_id', '=', 'sub.max_id')
                ->leftJoin('sys_org_element as f', 'f.fd_id', '=', 'a.doc_creator_id')
                ->leftJoin('km_review_main as m', 'm.fd_id', '=', 'c.fd_id')
                ->leftJoin('km_review_template as t', 't.fd_id', '=', 'm.fd_template_id')
                ->whereIn('e.fd_no', $this->informationUserIds)
                ->where('a.fd_type', 1)
                ->where('a.skip', 0)
                ->where('m.fd_template_id', '=', $this->templateId) // 資訊需求單範本ID
                //  日期條件（pending 用 create_time）
                // ->whereBetween('a.fd_create_time', [$startAt, $endAt]);
                ->whereBetween('m.doc_create_time', [$startAt, $endAt]);
        }

        if ($type === 'done') {
            $query = $dbBPM->table('sys_notify_todo_done_info as do')
                ->select(
                    'a.fd_id',
                    DB::raw("DATE_FORMAT(do.fd_finish_time, '%Y-%m-%d %H:%i:%s') as sort_time"),
                    'c.doc_subject',
                    'a.fd_subject',
                    'f.fd_no as account_id',
                    'f.fd_name as name',
                    't.fd_name as cate',
                    'a.fd_model_name',
                    'd.fd_start_date',
                    'a.fd_create_time',
                    DB::raw("DATE_FORMAT(m.doc_create_time, '%Y-%m-%d') as doc_create_time"),
                    DB::raw("DATE_FORMAT(do.fd_finish_time, '%Y-%m-%d') as finish_time"),
                    DB::raw("DATE_FORMAT(d.fd_start_date, '%Y-%m-%d') as start_date"),
                    DB::raw("DATE_FORMAT(m.doc_create_time, '%Y-%m-%d') as start_date2"),
                    DB::raw("DATE_FORMAT(a.fd_create_time, '%Y-%m-%d') as finish_date"),
                    DB::raw("
                        CASE c.doc_status
                            WHEN '00' THEN 5
                            WHEN '10' THEN 0
                            WHEN '11' THEN 4
                            WHEN '20' THEN 2
                            WHEN '30' THEN 3
                            WHEN '40' THEN 5
                        END AS status
                    "),
                    'e.fd_no'
                )
                ->leftJoin('sys_notify_todo as a', 'a.fd_id', '=', 'do.fd_todoid')
                ->leftJoin('sys_org_element as e', 'e.fd_id', '=', 'do.fd_elementid')
                ->leftJoin('lbpm_process as c', 'c.fd_id', '=', 'a.fd_model_id')
                ->leftJoinSub($sub, 'sub', fn($join) => $join->on('sub.fd_process_id', '=', 'c.fd_id'))
                ->leftJoin('lbpm_workitem as d', 'd.fd_id', '=', 'sub.max_id')
                ->leftJoin('sys_org_element as f', 'f.fd_id', '=', 'a.doc_creator_id')
                ->leftJoin('km_review_main as m', 'm.fd_id', '=', 'c.fd_id')
                ->leftJoin('km_review_template as t', 't.fd_id', '=', 'm.fd_template_id')
                ->whereIn('e.fd_no', $this->informationUserIds)
                ->where('a.fd_type', 1)
                ->where('m.fd_template_id', '=', $this->templateId) // 資訊需求單範本ID
                //  日期條件（done 用 finish_time）
                ->whereBetween('do.fd_finish_time', [$startAt, $endAt]);
        }

        return $query
            ->get()
            ->map(function ($item) use ($users, $status) {
                $isDone = isset($item->finish_time); // 完成時間
                $subject = $item->doc_subject ?: $item->fd_subject;
                $parts   = preg_split('/ - |：/u', $subject, 2);
                $item->it_name = $users[$item->fd_no]['name'] ?? '';
                $item->doc_subject = $parts[1] ?? $subject;
                $item->cate        = $item->cate ?: $item->fd_model_name;
                $item->dept_name   = $users[$item->account_id]['dept'] ?? '';
                $item->status_name = $status[$item->status] ?? '';
                $item->url         = 'https://bpm.masada.com.tw/sys/notify/sys_notify_todo/sysNotifyTodo.do?method=view&fdId=' . $item->fd_id;

                return $item;
            });
    }

    // 顯示統計資料
    public function showStatistics(Request $request)
    {

        $data = $this->data($request)->getData(true);

        return view('pages.admin.information_request_form.statistics', [
            'data' => $data,
        ]);
    }
}
