<?php
/*
    工事人員班工具清單 Controller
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
use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Actions\Common\Users;
use App\Actions\Common\Table;

use function Ramsey\Uuid\v1;

class WorkerToolIssueListController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.6015.view',    only: ['index', 'data']),
        ];
    }

    //列表
    public function index()
    {
        return view("partials.table", [
            'title' => '工事人員班工具領用/歸還表明細',
            'stitle' => '工事人員班工具領用/歸還表明細',
            'main' => 'works',
            'sub' => 'worker_tool_issue_list',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'toolbars' => 'pages/works/worker_tool_issue_list/worker_tool_issue_list-toolbar',
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
        ]);
    }


    // 取得工具資料for 列表
    public function data(Request $request)
    {
        $data = WorkerTool::select(
            'worker_tools.id',
            'worker_tools.name as tool_name',
            'worker_tools.spec',
            'worker_tools.qty',
            'worker_tools.created_by',
            'worker_tools.updated_by',
            'worker_tools.created_at',
            'worker_tools.updated_at',
            'u_created.name as created_name',
            'u_updated.name as updated_name'
        )
            ->leftJoin('users as u_created', 'worker_tools.created_by', '=', 'u_created.account_id')
            ->leftJoin('users as u_updated', 'worker_tools.updated_by', '=', 'u_updated.account_id')
            ->get()
            ->map(function ($item) {
                $item->created_by = $item->created_by . ' ' . ($item->created_name ?? '');
                $item->updated_by = $item->updated_by ? $item->updated_by . ' ' . ($item->updated_name ?? '') : '';
                unset($item->created_name, $item->updated_name);
                return $item;
            });

        return response()->json($data);
    }
    // 取得單筆工具資料
    public function show($id)
    {
        $tool = WorkerTool::findOrFail($id);

        // 將 created_by 改成帳號 + 姓名
        $user = User::where('account_id', $tool->created_by)->first();
        $user_update = User::where('account_id', $tool->updated_by)->first();
        if ($user) {
            $tool->created_by = $tool->created_by . ' ' . $user->name;
        }
        if ($user_update) {
            $tool->updated_by = $tool->updated_by . ' ' . $user_update->name;
        }

        return view('pages.works.worker_tool_issue_list.worker_tool_issue_list-edit', compact('tool'));
    }


    // 軟刪除工具資料
    public function destroy(Request $request, $id)
    {
        $tool = WorkerTool::findOrFail($id);

        $tool->updated_by = $request->user()->account_id ?? 'system';
        $tool->save(); // 先更新 updated_by

        $tool->delete(); // 軟刪除
        return response()->json(['success' => true]);
    }

    // 新增工具資料
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'spec' => 'required|string|max:255',
        ]);

        $data['created_by'] = Auth::user()->account_id;
        $data['created_at'] = now();
        $data['updated_by'] = Auth::user()->account_id;
        $data['updated_at'] = now();
        $tool = WorkerTool::create($data);

        return response()->json(['success' => true, 'data' => $tool]);
    }

    // 更新工具資料
    public function update(Request $request, $id)
    {
        // 找到工具資料
        $tool = WorkerTool::findOrFail($id);

        // 驗證表單欄位
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'spec' => 'required|string|max:255',
        ]);

        // 設定最後修改者
        $data['updated_by'] = Auth::user()->account_id ?? null;
        $data['updated_at'] = now();

        // 更新資料並強制更新 updated_at
        $tool->forceFill($data)->save();

        return response()->json([
            'success' => true,
            'data' => $tool,
        ]);
    }

    // 顯示新增工具頁面
    public function create()
    {
        $tool = (object)[
            'id' => null,
            'name' => '',
            'spec' => '',
            'qty' => 1,
            'created_by' => Auth::user()->account_id,
            'updated_by' => Auth::user()->account_id,
        ];

        return view('pages.works.worker_tool_issue_list.worker_tool_issue_list-edit', compact('tool'));
    }
}
