<?php
/*
    工事人員班工具領用表 Controller(簽核)
    @author Eric
    @date 2025-11-27
*/

namespace App\Http\Controllers\Approval;

use App\Http\Controllers\FlowController;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Auth;
use App\Models\WorkerTool;
use App\Models\WorkerToolIssueForms;
use App\Models\WorkerToolIssueItems;
use App\Models\User;
use App\Http\Controllers\FileUploadController;
use App\Actions\Common\File;
use App\Http\Resources\FileResource;


class WorkerToolIssueApprovalController extends FlowController implements HasMiddleware
{
    const FLOW_SLUG   = 'WorkerToolIssue';
    const FLOW_HEIGHT = '80px';
    const FLOW_SCROLL = false;
    const FLOW_TITLE  = '工事人員班工具領用/歸還表';
    const FLOW_VIEW   = 'pages.approval.worker_tool_issue.index';
    const FLOW_JS     = 'approval/worker_tool_issue_form';

    public static function middleware(): array
    {
        return [
            //new Middleware('permission:menu.6014.view',    only: ['index']),
            //new Middleware('permission:menu.6014.create',  only: ['create', 'store']),
            //new Middleware('permission:menu.6014.edit',    only: ['edit', 'update']),
            //new Middleware('permission:menu.6014.delete',  only: ['destroy']),
        ];
    }

    // 開啟領用表單（新增）
    public function create($id = null)
    {
        if ($id) {
            // 編輯模式
            $tools = WorkerTool::select(
                'worker_tools.*',
                'wtii.id as issue_item_id',
                'wtii.quantity as issued_quantity'
            )
                ->leftJoin('worker_tool_issue_items as wtii', function ($join) use ($id) {
                    $join->on('worker_tools.id', '=', 'wtii.tool_id')
                        ->where('wtii.issue_form_id', '=', $id);
                })
                ->whereNull('worker_tools.deleted_at')
                ->get()
                ->toArray();

            $issue = WorkerToolIssueForms::findOrFail($id);
        } else {
            // 新增模式
            $tools = WorkerTool::whereNull('deleted_at')->get()->toArray();
            $issue = new WorkerToolIssueForms();
        }

        $users = User::active()
            ->select('id', 'account_id', 'name')
            ->get()
            ->map(function ($u) {
                return [
                    'id'           => $u->id,
                    'account_id'   => $u->account_id,
                    'name'         => $u->name,
                    'display_name' => "{$u->name}({$u->account_id})",
                ];
            })
            ->toArray();

        foreach ($tools as &$tool) {
            $tool['item_no'] = 0;
        }
        return $this->createApprovalForm([
            //主資料
            'mainData' => [
                'action_type' => 'issue', // 預設領用
                'issue_date' => date('Y-m-d'), // 領用日期預設今天
                'tools'   => $tools,
                'issue'   => $issue,
            ],
            //下拉選項
            'options' => [
                'users'     => $users,
            ],
        ]);
    }

    //顯示
    public function show($id)
    {
        $formData = WorkerToolIssueForms::findOrFail($id)->toArray();

        $model = WorkerToolIssueForms::with(['approvalRequest.currentUsers.user', 'user', 'attachments'])->where('id', $id)->firstOrFail();

        // 編輯模式：取得工具並加上該領用單的領用數量
        $tools = WorkerToolIssueItems::select(
            'worker_tool_issue_items.id as issue_item_id',
            'worker_tool_issue_items.tool_id as id',
            'worker_tool_issue_items.item_no',
            'worker_tools.name',
            'worker_tools.spec'
        )
            ->join('worker_tools', 'worker_tool_issue_items.tool_id', '=', 'worker_tools.id')
            ->where('worker_tool_issue_items.form_id', $id)
            ->get()
            ->toArray();


        // 取得所有使用者資訊
        $users = User::active()
            ->select('id', 'account_id', 'name')
            ->get()
            ->map(function ($u) {
                return [
                    'id'           => $u->id,
                    'account_id'   => $u->account_id,
                    'name'         => $u->name,
                    'display_name' => "{$u->name}({$u->account_id})",
                ];
            })
            ->toArray();
        //ddd($model);
        return $this->showApprovalForm($model, [
            'mainData' => [
                'action_type' => $model->action_type,
                'user_id'     => $model->user_id,
                //'user'        => $model->user,
                //'user_name'   => $model->user->name . '(' . $model->user->account_id . ')',
                'tools'       => $tools,
                'issue'       => $formData,
                'remark'      => $formData['remark'] ?? '',
                'issue_date'  => $formData['issue_date'] ?? '',
                'attachments' => FileResource::collection($model->attachments),
            ],
            //下拉選項
            'options'       => [
                'users'     => $users,
            ],
        ]);
    }

    //建立(一開始建立起草人發布表單)
    public function store(Request $request)
    {
        return $this->storeApprovalForm($request, [
            // 建立主表與明細
            'createModel' => function ($request) {

                // 2️⃣ 新增主表資料
                $model = WorkerToolIssueForms::create([
                    'user_id' => $request['user_id'],
                    'issue_date'   => $request['issue_date'],
                    'remark'     => $request['remark'],
                    'action_type' => $request['action_type'],
                    'created_by' => Auth::id(),
                    'updated_by' => Auth::user()->account_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                    'area_no'   => User::find($request['user_id'])->area_no,
                ]);

                // 3️⃣ 新增明細表資料
                foreach ($request['tools'] as $tool) {
                    // 若 item_no = 0 或沒有輸入 → 跳過
                    if (empty($tool['item_no']) || intval($tool['item_no']) == 0) {
                        continue;
                    }
                    WorkerToolIssueItems::create([
                        'form_id'     => $model->id,
                        'tool_id'     => $tool['id'],
                        'item_no'     => $tool['item_no'],
                        'updated_by'  => Auth::user()->account_id,
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]);
                }
                //寫入附件
                if ($request->filled('attachments')) {
                    File::syncFiles($model, $request->attachments, 'worker_tool_issue_form', 'attachments');
                }
                return $model;
            },
            // 領用/歸還人員姓名
            $issue_user_name = User::find($request['user_id'])->name,

            // 領用 or 歸還
            $action_type_txt = '領用/歸還',
            // 自訂主旨
            'subject' => function ($model, $request) use ($issue_user_name, $action_type_txt) {
                return self::FLOW_TITLE . "：" . $issue_user_name . " " . $action_type_txt . " 日期 {$model->issue_date}";
            },
        ]);
    }

    // 更新資料，可能是編輯或簽核時更新
    public function update(Request $formData, $uuid)
    {
        return $this->updateApprovalForm($formData, $uuid, [
            // 更新主表與明細
            'updateModel' => function ($model, $request) {

                //智能更新主表
                $this->smartUpdate($model, $request, [
                    'action_type', // 領用或繳回
                    'issue_date', // 領用/繳回日期
                    'user_id', // 領用員工帳號
                    'remark', // 備註  
                    /* 'updated_by', // 最後修改者員工編號
                    'created_by', // 建立者員工id
                    'created_at', // 建立時間
                    'updated_at', // 最後修改時間
                    'area_no', // 區域編號 */
                ]);
                // 更新明細
                if ($request->has('tools')) {
                    WorkerToolIssueItems::where('form_id', $model->id)->delete();
                    foreach ($request->tools as $item) {
                        WorkerToolIssueItems::create([
                            'form_id'     => $model->id,
                            'tool_id'     => $item['id'],
                            'item_no'     => $item['item_no'],
                            'updated_by'  => Auth::user()->account_id,
                            'created_at'  => now(),
                            'updated_at'  => now(),
                        ]);
                    }
                }

                //更新附件
                if ($request->filled('attachments')) {
                    File::syncFiles($model, $request->attachments, 'worker_tool_issue_form', 'attachments');
                }

                return $model;
            },
        ]);
    }
}
