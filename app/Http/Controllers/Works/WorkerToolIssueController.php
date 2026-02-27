<?php
/*
    工事人員班工具領用表 Controller 表單
    @author Eric
    @date 2025-11-27
*/

namespace App\Http\Controllers\Works;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use App\Enums\Area;
use App\Models\WorkerTool;
use App\Models\WorkerToolIssueForms;
use App\Models\WorkerToolIssueItems;
use Illuminate\Support\Facades\DB;
use App\Actions\Common\Table;



class WorkerToolIssueController extends Controller implements HasMiddleware
{
    const FLOW_SLUG   = 'WorkerToolIssue'; // WorkerToolIssue
    const FLOW_HEIGHT = '80px';
    const FLOW_SCROLL = false;
    const FLOW_TITLE  = '工事人員班工具領用表';
    const FLOW_VIEW   = 'pages.works.worker_tool_issue.worker_tool_issue-edit';

    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.6014.view',    only: ['index', 'data']),
        ];
    }

    //列表
    public function index()
    {
        return view("partials.table", [
            'title' => '工事人員工具領用/歸還表',
            'stitle' => '工事人員工具領用/歸還表',
            'main' => 'works',
            'sub' => 'worker_tool_issue',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'toolbars' => 'pages/works/worker_tool_issue/worker_tool_issue-toolbar',
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            'date' => true,
        ]);
    }


    // 取得工具領用資料列表，包含使用者名稱與工具名稱(含數量)
    public function data(Request $request)
    {
        [$start, $end] = Table::getRange($request);
        $user = Auth::user();
        $user_id = $user->account_id;

        $data = WorkerToolIssueForms::select(
            'worker_tool_issue_forms.id',
            'users.account_id as user_account',
            'users.name as user_name',
            'users.area_no as area',
            'worker_tool_issue_forms.issue_date',
            'worker_tool_issue_forms.action_type',
            'worker_tool_issue_forms.remark',
            'worker_tool_issue_forms.created_at',
            'worker_tool_issue_forms.updated_at',
            'worker_tool_issue_forms.updated_by as form_updated_by',
            'updater.name as updated_name',
            'approval_requests.id as approval_status',
            'approval_status.status_name', // 最終審核狀態名稱
            'approval_requests.uuid',
            DB::raw('GROUP_CONCAT(CONCAT(worker_tools.name, "(", worker_tool_issue_items.item_no, ")") SEPARATOR ", ") as tools_name')
        )
            ->leftJoin('users', 'worker_tool_issue_forms.user_id', '=', 'users.id')
            ->leftJoin('users as updater', 'worker_tool_issue_forms.updated_by', '=', 'updater.account_id')
            ->leftJoin('worker_tool_issue_items', 'worker_tool_issue_items.form_id', '=', 'worker_tool_issue_forms.id')
            ->leftJoin('worker_tools', 'worker_tools.id', '=', 'worker_tool_issue_items.tool_id')

            // ⭐ 使用 approval_requests_id 去 JOIN approval_requests
            ->leftJoin('approval_requests', 'approval_requests.id', '=', 'worker_tool_issue_forms.approval_requests_id')

            // ⭐ approval_requests.status → approval_status.id
            ->leftJoin('approval_status', 'approval_requests.status', '=', 'approval_status.id')

            ->when($start && $end, function ($query) use ($start, $end) {
                $query->whereBetween('worker_tool_issue_forms.issue_date', [$start, $end]);
            })
            // ->when($user->cannot('permission:menu.6014.view_all'), function ($query) use ($user_id) {
            //     $query->where('worker_tool_issue_forms.user_id', $user_id);
            // })

            ->groupBy(
                'worker_tool_issue_forms.id',
                'worker_tool_issue_forms.user_id',
                'users.name',
                'users.area_no',
                'worker_tool_issue_forms.issue_date',
                'worker_tool_issue_forms.action_type',
                'worker_tool_issue_forms.remark',
                'worker_tool_issue_forms.created_at',
                'worker_tool_issue_forms.updated_at',
                'worker_tool_issue_forms.updated_by',
                'updater.name',
                'approval_status.status_name'
            )
            ->orderByDesc('worker_tool_issue_forms.id')
            ->orderByDesc('approval_status.status_name') // ⭐ 排序用最新狀態
            ->get();

        $data = $data->map(function ($row) {
            $row->area = Area::txtShort($row->area ?? '');
            return $row;
        });

        return response()->json($data);
    }
}
