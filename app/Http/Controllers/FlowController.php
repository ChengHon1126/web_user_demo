<?php

namespace App\Http\Controllers;

/* use Illuminate\Routing\Controller; */
use App\Actions\Common\Flow;
use App\Models\User;
use App\Enums\Area;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\ApprovalRequest;

//共用繼承的Controller
abstract class FlowController extends Controller
{
    const FLOW_SLUG   = '';
    const FLOW_HEIGHT = '80px';
    const FLOW_SCROLL = false;
    const FLOW_TITLE  = '';
    const FLOW_VIEW   = '';
    const FLOW_JS     = '';

    //共享流程常數到 view
    protected function view(string $view, array $data = [])
    {
        //$data['flowConfig'] = $this->getFlowConfig();
        return view($view, $data);
    }

    //顯示簽核表單
    protected function showApprovalForm($model, array $data = [], array $options = [])
    {
        $flow = Flow::GetFlow($model->approvalRequest);

        $currentUserId = Auth::id();
        $currentUserIds = $model->approvalRequest->currentUsers
            ->pluck('assigned_user_id')
            ->toArray();

        $assignment = $model->approvalRequest->assignments
            ->where('assigned_user_id', $currentUserId)
            ->first();
        //ddd($assignment);
        // 判斷是否為起草節點且當前使用者是處理人員
        $isDraft = $model->approvalRequest->status == ApprovalRequest::STATUS_DRAFT && $model->approvalRequest->created_by == $currentUserId;
        //ddd($currentUserId);
        $isStart = ($model->approvalRequest->current_step === 'START' && in_array($currentUserId, $currentUserIds)) ||
                   $isDraft;

        // 自動注入基礎資料到 mainData
        $baseMainData = [
            'creator_name' => $model->creator->name . '(' . $model->creator->account_id . ')',
            'created_date' => $model->created_at->format('Y-m-d'),
            'creator_dept' => $model->creator->person->department->dept_id ?? '',
            'creator_dept_name' => $model->creator->person->department->dept_name ?? '',
            'creator_area_no' => $model->area_no ?? '',
            'creator_area_name' => Area::txtShort($model->area_no ?? ''),
        ];

        // 如果傳入的 $data 包含 mainData，則合併；否則創建新的 mainData
        if (isset($data['mainData'])) {
            $data['mainData'] = array_merge($baseMainData, $data['mainData']);
        } else {
            $data['mainData'] = $baseMainData;
        }
        //ddd($model->approvalRequest->current_step_users);
        return $this->view(static::FLOW_VIEW, [
            'isCreate'  => false,
            'isStart'   => $isStart,
            'isDraft'   => $isDraft,
            'currentStep' => $model->approvalRequest->current_step,
            'currentUsersId' => $model->approvalRequest->current_step_users->pluck('id')->toArray(),
            'approvalIframe' => request()->has('approvalIframe') && request()->get('approvalIframe') == 1,
            'allData'   => array_merge([
                'isCreate'  => false,
                'isStart' => $isStart,
                'isDraft'   => $isDraft,
                'title'         => $options['title'] ?? static::FLOW_TITLE,
                'js'            => $options['js'] ?? static::FLOW_JS,
                'havePermit'    => $isDraft ? true : false, // 查看模式預設無提交權限
                'flow'          => [
                    'definition'    => $flow->flow_definition,
                    'request'       => $model->approvalRequest,
                    'uuid'          => $model->approvalRequest->uuid,
                    'status'        => $model->approvalRequest->status,
                    'currentUsers'  => $model->approvalRequest->current_step_users,
                    'currentStep'   => $model->approvalRequest->current_step,
                    'isAddSign'     => $assignment?->go_to_assignment_id ? true : false,
                    'nextStep'      => Flow::GetNextStep($model->approvalRequest),
                    'backSteps'     => Flow::GetBackSteps($model->approvalRequest),
                    'logs'          => Flow::GetLogs($model->approvalRequest),
                    'slugs'         => Flow::GetSlugs($model->approvalRequest),
                    'users'         => User::getActiveUsers(['id', 'account_id', 'name'],Auth::id()),
                    'height'        => $options['height'] ?? static::FLOW_HEIGHT,
                    'scroll'        => $options['scroll'] ?? static::FLOW_SCROLL,
                ]
            ], $data)
        ]);
    }

    //建立簽核表單
    protected function createApprovalForm(array $data = [], array $options = [])
    {
        $slug = $options['flowSlug'] ?? static::FLOW_SLUG;
        $havePermit = $options['havePermit'] ?? true;
        $flow = Flow::GetFlow($slug);
        /* if($slug){
            $flow = Flow::GetFlow($slug);
        }else{
            $flow = Flow::GetFlow(static::FLOW_SLUG);
        } */

        // 自動注入基礎資料到 mainData
        $baseMainData = [
            'creator_name' => Auth::user()->name . '(' . Auth::user()->account_id . ')',
            'created_date' => now()->format('Y-m-d'),
            'creator_dept' => Auth::user()->person->dept_id ?? '',
            'creator_dept_name' => Auth::user()->person->department->dept_name ?? '',
            'creator_area_no' => Auth::user()->area->area_no ?? '',
            'creator_area_name' => Auth::user()->area->area_short ?? '',
        ];

        // 如果傳入的 $data 包含 mainData，則合併；否則創建新的 mainData
        if (isset($data['mainData'])) {
            $data['mainData'] = array_merge($baseMainData, $data['mainData']);
        } else {
            $data['mainData'] = $baseMainData;
        }

        return $this->view(static::FLOW_VIEW, [
            'isCreate'  => true,
            'isStart'   => true,
            'isDraft'   => false,
            'currentStep' => 'START',
            'approvalIframe'=> false,
            'allData'   => array_merge([
                'isCreate'  => true,
                'isStart'    => true,
                'isDraft'   => false,
                'title'         => $options['title'] ?? static::FLOW_TITLE,
                'js'            => $options['js'] ?? static::FLOW_JS,
                'havePermit'    => $havePermit,
                'flow'          => [
                    'definition'    => $flow->flow_definition,
                    'currentStep'   => 'START',
                    'nextStep'      => Flow::GetNextStep($flow),
                    'status'        => 0,
                    'height'        => $options['height'] ?? static::FLOW_HEIGHT,
                    'scroll'        => $options['scroll'] ?? static::FLOW_SCROLL,
                ]
            ], $data)
        ]);
    }

    protected function storeApprovalForm(Request $request, array $options = []): JsonResponse
    {
        DB::beginTransaction();
        try {
            // 執行建立模型
            if (!isset($options['createModel']) || !is_callable($options['createModel'])) {
                throw new \Exception('必須提供 createModel 回調函數');
            }
            
            $model = $options['createModel']($request);
            
            if (!$model) {
                throw new \Exception('模型建立失敗');
            }

            // 建立前的回調
            if (isset($options['beforeStart']) && is_callable($options['beforeStart'])) {
                $options['beforeStart']($model, $request);
            }

            // 啟動流程
            $flowSlug = $options['flowSlug'] ?? static::FLOW_SLUG;
            //ddd($flowSlug);
            if (isset($options['subject'])) {
                // 檢查是否為 Closure
                $subject = is_callable($options['subject']) 
                    ? $options['subject']($model, $request) 
                    : $options['subject'];
            } else {
                $subject = $this->buildSubject($model, $request);
            }
            $approvalRequest = Flow::Start($flowSlug, $model, $subject, $request);
            /* if($request->acction === 'submit'){
                $model->approval_requests_id = $approvalRequest->id;
                $model->save();
            } */

            // 啟動後的回調
            if (isset($options['afterStart']) && is_callable($options['afterStart'])) {
                $options['afterStart']($model, $request, $approvalRequest);
            }

            DB::commit();
            
            $message = $options['successMessage'] ?? '新增成功';
            return response()->json([
                'success' => true,
                'uuid' => $approvalRequest->uuid,
                'message' => $message
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return error_response($e);
        }
    }

    protected function buildSubject($model, Request $request): string
    {
        $title = static::FLOW_TITLE ?? '審核申請';
        $identifier = $request->contract_no ?? $request->bill_no ?? $model->id;
        $description = $request->custom ?? $request->subject ?? '';
        
        return "{$title}：{$identifier} {$description}";
    }

    protected function updateApprovalForm(Request $formData, string $uuid, array $options = []): JsonResponse
    {
        Log::info('=== updateApprovalForm 開始 ===', [
            'uuid' => $uuid,
            'submitAction' => $formData->submitAction ?? 'null',
        ]);
        
        DB::beginTransaction();
        try {
            // 取得申請單與關聯模型
            Log::info('查詢 ApprovalRequest', ['uuid' => $uuid]);
            $approval = ApprovalRequest::where('uuid', $uuid)->firstOrFail();
            
            Log::info('ApprovalRequest 查詢成功', [
                'approval_id' => $approval->id,
                'model_type' => $approval->model_type,
                'model_id' => $approval->model_id,
            ]);
            
            // 跨資料庫查詢：手動根據 model_type 和 model_id 查詢模型
            $modelClass = $approval->model_type;
            if (!class_exists($modelClass)) {
                Log::error('模型類別不存在', ['model_class' => $modelClass]);
                throw new \Exception('模型類別不存在：' . $modelClass);
            }
            
            Log::info('開始查詢模型', [
                'model_class' => $modelClass,
                'model_id' => $approval->model_id,
            ]);
            
            $model = $modelClass::find($approval->model_id);
            
            Log::info('模型查詢結果', [
                'found' => $model ? 'yes' : 'no',
                'model_connection' => $model ? $model->getConnectionName() : 'null',
            ]);

            if (!$model) {
                Log::error('找不到關聯的資料模型', [
                    'model_class' => $modelClass,
                    'model_id' => $approval->model_id,
                ]);
                throw new \Exception('找不到關聯的資料模型');
            }

            // 執行更新模型資料
            if (isset($options['updateModel']) && is_callable($options['updateModel'])) {
                Log::info('執行 updateModel 回調');
                $options['updateModel']($model, $formData);
            }

            //如果是暫存則直接回傳
            if($formData->submitAction === 'save'){
                Log::info('暫存模式，直接返回');
                DB::commit();
                return response()->json(['success' => true, 'message' => '暫存成功']);
            }

            // 流程處理前的回調
            if (isset($options['beforeProcess']) && is_callable($options['beforeProcess'])) {
                Log::info('執行 beforeProcess 回調');
                $options['beforeProcess']($model, $formData);
            }

            // 處理流程
            Log::info('開始處理流程', ['uuid' => $uuid]);
            $request = Flow::Process($uuid, $formData);
            $request->refresh();
            Log::info('流程處理完成', ['current_step' => $request->current_step]);
            
            // 流程處理後的回調
            if (isset($options['afterProcess']) && is_callable($options['afterProcess'])) {
                Log::info('執行 afterProcess 回調');
                $options['afterProcess']($model, $formData, $request);
            }

            //ddd($request->current_step);

            
            // 節點 slug 回調
            if (isset($options['onStep']) && is_array($options['onStep'])) {
                foreach ($options['onStep'] as $slug => $callback) {
                    if ($request->current_step === $slug && is_callable($callback)) {
                        $callback($model, $formData, $request);
                    }
                }
            }

            //ddd($result['action']);
            // 根據流程結果執行對應動作
            /* if ($result['action'] === '核准') {
                if (isset($options['onApproved']) && is_callable($options['onApproved'])) {
                    $options['onApproved']($model, $formData);
                }
            } elseif ($result['action'] === '退回') {
                if (isset($options['onRejected']) && is_callable($options['onRejected'])) {
                    $options['onRejected']($model, $formData);
                }
            } */

            //自動模擬下一位
            if($formData->autoImpersonate){
                Log::info('自動模擬下一位');
                $approval->refresh();
                $users = $approval->current_step_users;
                //ddd($users);
                if(!$users->isEmpty()){
                    $account_id = $approval->current_step_users->first()->account_id;
                    Log::info('模擬使用者', ['account_id' => $account_id]);
                    app(\App\Http\Controllers\Admin\UsersController::class)->impersonate($account_id);
                }
            }

            DB::commit();
            Log::info('=== updateApprovalForm 成功完成 ===');
            
            $message = $options['successMessage'] ?? '更新成功';
            return response()->json(['success' => true, 'message' => $message]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('=== updateApprovalForm 發生錯誤 ===', [
                'uuid' => $uuid,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
            return error_response($e);
        }
    }

    //智能更新資料
    protected function smartUpdate($model, Request $request, array $fillableFields)
    {
        $updateData = collect($fillableFields)
            ->filter(fn($field) => $request->filled($field))
            ->mapWithKeys(fn($field) => [$field => $request->input($field)])
            ->toArray();
        
        if (!empty($updateData)) {
            /* $updateData['updated_by'] = Auth::id();
            $updateData['updated_at'] = now(); */
            $model->update($updateData);
        }
        
        return !empty($updateData);
    }

}
