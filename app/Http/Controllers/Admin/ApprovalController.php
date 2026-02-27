<?php
/*
    流程管理
    @author Zeke
    @date 2025-08-21
*/

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;;

use Carbon\Carbon;
use Spatie\Permission\Models\Role;
use App\Services\FlowDefinitionSyncService;
use App\Actions\Common\Flow;
use App\Models\ApprovalFlow;
use App\Models\ApprovalFlowHistory;
use App\Models\ApprovalRequest;
use App\Models\ApprovalAssignment;
use App\Models\User;



class ApprovalController extends Controller implements HasMiddleware
{

    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.1006.view',    only: ['index', 'data']),
            new Middleware('permission:menu.1006.create',  only: ['create', 'store']),
            new Middleware('permission:menu.1006.edit',    only: ['edit', 'update']),
            new Middleware('permission:menu.1006.delete',  only: ['destroy']),
        ];
    }

    //列表
    public function index()
    {
        return view("partials.table", [
            'title' => '流程管理',
            'subtitle' => '簽核',
            'main' => 'admin',
            'sub' => 'approval',
            'filter' => ['header'],
            'border' => true, //邊框
            'strip' => true, //斑馬紋
            'create' => '新增流程',
        ]);
    }

    //列表資料
    public function data()
    {
        $flows = DB::table('approval_flows as a')
            ->select(
                'a.id',
                'a.current_version',
                'a.name',
                'a.slug',
                'a.form_controller',
                'a.form_method',
                'a.form_param_key',
                DB::raw("
                    CASE a.flow_status 
                        WHEN 0 THEN '草稿'
                        WHEN 1 THEN '發佈'
                        WHEN 2 THEN '取消'
                    END AS flow_status
                "),
                'a.created_by',
                'b.name as creator',
                DB::raw('DATE_FORMAT(a.created_at, "%Y-%m-%d %H:%i") as created_at'),
                DB::raw('(SELECT COUNT(*) FROM approval_requests WHERE flow_id = a.id AND deleted_at IS NULL) as total_count'),
                DB::raw('(SELECT COUNT(*) FROM approval_requests WHERE flow_id = a.id AND status = 3 AND deleted_at IS NULL) as approved_count'),
                DB::raw('(SELECT COUNT(*) FROM approval_requests WHERE flow_id = a.id AND status = 4 AND deleted_at IS NULL) as rejected_count'),
                DB::raw('(SELECT COUNT(*) FROM approval_requests WHERE flow_id = a.id AND status IN (1, 2) AND deleted_at IS NULL) as pending_count')
            )
            ->leftJoin('users as b', 'a.created_by', '=', 'b.id')
            ->get();
        return response()->json($flows);
    }

    public function details($id)
    {
        return view('partials.table-detail', [
            'title'    => '列表',
            'detailId' => $id,
        ]);
    }

    public function detailsData($id)
    {
        $data = ApprovalRequest::with('status', 'creator', 'currentStep', 'currentUsers.user')
            ->select(
                'id',
                'uuid',
                'subject',
                'status',
                'created_by',
                'created_at',
                'current_step',
                'current_step_id',
                'submitted_at',
                'completed_at',
                'flow_version',
            )
            ->where('flow_id', $id)
            ->get()
            ->map(function ($item) {
                // 取所有當前處理人名字（陣列）
                $currentUserNames = $item->currentUsers->map(function ($assignment) {
                    return $assignment->user->name ?? '';
                })->filter()->values();
                // 只取第一位名字
                $firstUserName = $currentUserNames->first() ?? '';
                // 你可以選擇回傳全部或只回傳第一位
                $item->current_user_names = $currentUserNames;
                $item->current_user_name = $firstUserName;
                return $item;
            });
        return response()->json($data);
    }

    //新增
    public function create()
    {
        return view('pages.admin.approval.approval-edit', [
            'isEdit' => false,
        ]);
    }

    //建立
    public function store(Request $request)
    {
        DB::transaction(function () use ($request) {
            $isPublish = $request->action == 'publish';
            $flow_definition = json_decode($request->flow_definition, true);

            // 建或更新流程
            $flow = ApprovalFlow::create([
                'name'              => $request->name,
                'slug'              => $request->slug,
                'current_version'   => 0, //草稿時版本為0
                //'form_model'        => $request->form_model,
                'form_controller'   => $request->form_controller,
                'form_method'       => 'show',
                'form_param_key'    => 'id',
                'flow_definition'   => $flow_definition,
                'flow_status'       => $isPublish ? 1 : 0,
                'created_by'        => Auth::id(),
            ]);

            //直接發布
            if ($isPublish) {

                $flow->current_version = 1;
                $flow->published_by = Auth::id();
                $flow->published_at = now();
                $flow->save();

                // 存歷史版本
                ApprovalFlowHistory::create([
                    'approval_flow_id'  => $flow->id,
                    'version'           => 1,
                    'name'              => $request->name,
                    //'form_model'        => $request->form_model,
                    'form_controller'   => $request->form_controller,
                    'form_method'       => 'show',
                    'form_param_key'    => 'id',
                    'flow_definition'   => $flow_definition,
                    'published_by'      => Auth::id(),
                    'published_at'      => now(),
                ]);

                // 轉換 flow_definition 轉換到 steps/roles/transitions
                Flow::DefToStep($flow->id);
            }
        });

        return response()->json(['success' => true]);
    }

    //編輯
    public function edit($id)
    {
        return view('pages.admin.approval.approval-edit', [
            'data' => ApprovalFlow::findOrFail($id),
            'isEdit' => true,
        ]);
    }

    //更新
    public function update(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $isPublish = $request->action == 'publish';
            $flow_definition = json_decode($request->flow_definition, true);
            $flow = ApprovalFlow::findOrFail($id);
            $flow->name = $request->name;
            $flow->slug = $request->slug;
            $flow->form_controller = $request->form_controller;
            //$flow->form_method = $request->form_method;
            //$flow->form_param_key = $request->form_param_key;
            //$flow->form_route = $request->form_route;
            //$flow->form_model = $request->form_model;
            $flow->flow_definition = $flow_definition;

            //還在草稿階段
            if ($flow->flow_status == 0 && !$isPublish) {
                $flow->save();
            } else {
                $flow->current_version += 1; // 版本號+1
                $flow->flow_status = 1;     // 標記為已發布
                $flow->save();

                // 存歷史版本
                ApprovalFlowHistory::create([
                    'approval_flow_id'  => $flow->id,
                    'version'           => $flow->current_version,
                    'name'              => $request->name,
                    //'form_model'        => $request->form_model,
                    'form_controller'   => $request->form_controller,
                    'form_method'       => 'show',
                    'form_param_key'    => 'id',
                    'flow_definition'   => $flow_definition,
                    'published_by'      => Auth::id(),
                    'published_at'      => now(),
                ]);
                Flow::DefToStep($flow->id);
            }

            DB::commit();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            DB::rollBack();
            return error_response($e);
        }
    }

    //編輯節點
    public function step(Request $request)
    {
        $data['params'] = $request->all();
        $data['roles'] = Role::where('name', '!=', '超級管理員')->get();
        $data['users'] = User::all();
        return view('pages.admin.approval.approval-step', $data);
    }

    //申請單(request)詳情
    public function show(Request $request, $uuid)
    {
        $approval = ApprovalRequest::where('uuid', $uuid)->firstOrFail();
        $model = $approval->model;
        if (! $model) {
            abort(404, '相關資料不存在');
        }
        // 依據 model_type 派發到不同 controller
        [$controller, $method, $params] = $this->resolveTarget($approval, $model);

        // 呼叫並回傳目標 Controller@method
        // ddd($controller);
        $controllerInstance = app($controller);

        return app()->call([$controllerInstance, $method], $params);
    }

    //解析目標 Controller
    protected function resolveTarget(ApprovalRequest $approval, $model): array
    {
        // 從資料庫取得流程設定
        /* $flowHistory = ApprovalFlowHistory::where('approval_flow_id', $approval->flow_id)
            ->where('version', $approval->flow_version)
            ->first(); */

        $flow = ApprovalFlow::where('id', $approval->flow_id)->first();

        if (!$flow) {
            abort(500, "找不到流程設定");
        }

        if (!$flow->form_controller) {
            abort(500, "流程設定不完整");
        }

        // 自動補上命名空間前綴
        $controller = $flow->form_controller;
        // 檢查是否已有完整命名空間
        if (
            strpos($controller, 'App\\Http\\Controllers\\') !== 0 &&
            strpos($controller, '\\App\\Http\\Controllers\\') !== 0
        ) {
            // 移除開頭的反斜線（如果有）
            $controller = ltrim($controller, '\\');
            $controller = "App\\Http\\Controllers\\" . $controller;
        }

        return [
            $controller,
            $flow->form_method,
            [$flow->form_param_key => $model->getKey()],
        ];
    }

    //處理流程
    public function process(Request $formData, $uuid)
    {
        try {
            // 取得申請單
            $approval = ApprovalRequest::where('uuid', $uuid)->firstOrFail();
            // ddd($approval);
            $model = $approval->model;

            if (!$model) {
                throw new \Exception('找不到關聯的資料模型');
            }

            // 解析目標 Controller
            [$controller, $method, $params] = $this->resolveTarget($approval, $model);

            // 動態呼叫對應 Controller 的 update 方法
            $controllerInstance = app($controller);
            // 檢查 Controller 是否有 update 方法
            if (method_exists($controllerInstance, 'update')) {
                // 調用各模組的 update 方法處理業務邏輯
                $response = app()->call([$controllerInstance, 'update'], [
                    'uuid' => $uuid,
                    'formData' => $formData
                ]);

                DB::commit();
                return $response;
            }

            // 如果沒有 update 方法，執行預設流程處理
            $result = Flow::Process($uuid, $formData);

            DB::commit();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            DB::rollBack();
            return error_response($e);
        }
    }
    /* public function process(Request $formData, $uuid){
        DB::beginTransaction();
        try{
            //處理流程
            $result = Flow::Process($uuid, $formData);

            DB::commit();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            DB::rollBack();
            return error_response($e);
        }
    } */


    public function iframe()
    {
        $request = ApprovalAssignment::leftJoin('approval_requests as a', 'a.id', '=', 'approval_assignments.request_id')
            ->where('approval_assignments.status', 1) //待處理
            ->where('approval_assignments.assigned_user_id', Auth::id())
            ->orderBy('approval_assignments.created_at', 'desc')
            ->get()
            ->map(function ($item) {
                $creator = $item->request->creator;
                return (object)[
                    'doc_subject'       => $item->request->subject,
                    'name'              => $creator->name ?? '',
                    'dept_name'         => $creator->person->department->dept_name ?? '',
                    'fd_urgency'        => 3,
                    'start_date'        => $item->created_at->format('n/j'),
                    'fd_create_time'    => $item->created_at,
                    'fd_id'             => $item->id,
                    'type'              => '新OA',
                    'url'               => url('request/' . $item->request->uuid),
                ];
            });
        return view('pages.admin.approval.approval-iframe', [
            'requests' => $request,
        ]);
    }


    public function printBatch(Request $request)
    {
        $uuidsString = $request->input('uuids', '');
        $allUuids = array_filter(explode(',', $uuidsString));

        $uuids = [];
        $fdIds = [];

        foreach ($allUuids as $item) {
            if (strlen($item) === 15) {
                $uuids[] = $item;
            } else {
                $fdIds[] = $item;
            }
        }

        if (empty($uuids) && empty($fdIds)) {
            abort(400, '請選擇要列印的申請單');
        }

        // 收集所有申請單的內容
        $printContents = [];

        foreach ($uuids as $uuid) {
            try {
                $approval = ApprovalRequest::where('uuid', $uuid)->firstOrFail();
                $model = $approval->model;

                if (!$model) {
                    continue; // 跳過找不到的資料
                }

                // 解析目標 Controller
                [$controller, $method, $params] = $this->resolveTarget($approval, $model);

                // 呼叫目標 Controller 的 show 方法
                $controllerInstance = app($controller);
                $response = app()->call([$controllerInstance, $method], $params);

                // 取得 HTML 內容
                if ($response instanceof \Illuminate\View\View) {
                    $printContents[] = [
                        'uuid' => $uuid,
                        'subject' => $approval->subject,
                        'content' => $response->render(),
                        'flow_name' => $approval->flow->name ?? '',
                    ];
                }
            } catch (\Exception $e) {
                // 記錄錯誤但繼續處理其他單據
                \Log::error("批量列印失敗 UUID: {$uuid}", ['error' => $e->getMessage()]);
                continue;
            }
        }

        $dbBPM = DB::connection('bpm');
        $wms_old_links = [];

        foreach ($fdIds as $fdId) {
            // order by fd_create_time desc
            $data = $dbBPM->table('sys_notify_todo as todo')
                ->where('todo.fd_id', $fdId)
                ->select('todo.fd_link')
                ->orderBy('todo.fd_create_time', 'desc')
                ->first();

            $wms_old_links[] = $data ? $data->fd_link : null;
        }


        if (empty($printContents) && empty($wms_old_links)) {
            abort(404, '沒有可列印的申請單');
        }

        return view('pages.admin.approval.print-batch', [
            'printContents' => $printContents,
            'wms_old_links' => $wms_old_links,
        ]);
    }
}
