<?php
namespace App\Actions\Common;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Models\ApprovalFlow;
use App\Models\ApprovalStep;
use App\Models\ApprovalStepRole;
use App\Models\ApprovalTransition;
use App\Models\ApprovalRequest;
use App\Models\ApprovalAssignment;
use App\Models\ApprovalLog;
use App\Models\ApprovalFlowHistory;
use App\Models\User;
use App\Jobs\CallApiJob;
use App\Actions\Common\File;
use App\Models\Files;

//主表一定要建立的欄位
//approval_requests_id (關聯 approval_requests.id)
//status (關聯 approval_status.id)

class Flow
{
    //取得流程圖
    public static function GetFlow($input)
    {
        if (is_string($input)) {
            // 傳入 slug，找新建流程
            return ApprovalFlow::where('slug', $input)->first();
        } elseif ($input instanceof ApprovalRequest) {
            // 傳入 request，找歷史流程
            return ApprovalFlowHistory::where('approval_flow_id', $input->flow_id )
                ->where('version', $input->flow_version)
                ->first();
        }
    }

    public static function GetSlugs($request)
    {
        // 只取 step_slug 陣列
        return $request->logs()
            ->with('step:id,step_slug')
            ->orderBy('created_at', 'asc')
            ->get()
            ->pluck('step.step_slug')
            ->toArray();
    }

    //取得處理紀錄
    public static function GetLogs($request)
    {
        return $request->logs()
            ->with('user:id,account_id,name', 'step:id,step_name')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();
    }

    //取得下一步驟(即將流向)
    public static function GetNextStep($param, $model = null, $request = null, $doNext = false)
    {
        if($param instanceof ApprovalRequest){
            //已啟動流程的時候,帶入$request
            if($param->status==3 || $param->status==4 || $param->status==5){//已完成||已駁回||已作廢
                return null;
            }
            $flowId = $param->flow_id;
            $flowVersion = $param->flow_version;
            $currentStepId = $param->current_step_id;
            $assignment = $param->lastMyAssignment();
            if($assignment && $assignment->go_to_step_id){
                //如果有指定要回到的節點,就回到該節點
                $nextStep = ApprovalStep::find($assignment->go_to_step_id);
                $userIds = self::getStepUserIds($param, $nextStep, true);
                return [
                    'type'      => 'normal',
                    'users'     => User::with('person.department', 'person.post')->whereIn('id', $userIds)->get(),
                    'nextStep'  => $nextStep,
                    'stepRoles' => ApprovalStepRole::where('step_id', $nextStep->id)->first(),
                ];
            }else if($assignment && $assignment->go_to_assignment_id){
                //如果是加簽結束後回到的節點
                $goToAssignment = ApprovalAssignment::find($assignment->go_to_assignment_id);
                if($goToAssignment){
                    $nextStep = ApprovalStep::find($goToAssignment->step_id);
                    $userIds = [$goToAssignment->assigned_user_id];
                    return [
                        'type'      => 'normal',
                        'users'     => User::with('person.department', 'person.post')->whereIn('id', $userIds)->get(),
                        'nextStep'  => $nextStep,
                        'stepRoles' => ApprovalStepRole::where('step_id', $nextStep->id)->first(),
                    ];
                }
            }
            $nextStep = ApprovalTransition::findNextStep($flowId, $flowVersion, $currentStepId);
            $model = $param->model;
            $request = $param;
        }else if($param instanceof ApprovalFlow){
            //新建的時候,帶入$flow
            $startStep = self::findStartStep($param);
            $flowId = $param->id;
            $flowVersion = $param->current_version;
            $currentStepId = $startStep->id;
            $nextStep = ApprovalTransition::findNextStep($flowId, $flowVersion, $currentStepId);
        }else if($param instanceof ApprovalStep){
            //再往下一步找的時候,帶入$step0
            $flowId = $param->flow_id;
            $flowVersion = $param->flow_version;
            $nextStep = $param;
        }else if($param==='start'){
            //取得起始節點的下一步
            $flowId = $request->flow_id;
            $flowVersion = $request->flow_version;
            $currentStepId = $request->current_step_id;
            $nextStep = ApprovalTransition::findNextStep($flowId, $flowVersion, $currentStepId);
            $param = $request;
        }else{
            throw new \Exception("參數錯誤");
        }

        //下一步的節點類型
        /* if(!$nextStep){
            return null;
        } */
        switch ($nextStep->approval_type) {
            case 'decision':
                $steps = ApprovalTransition::where('flow_id', $flowId)
                    ->where('flow_version', $flowVersion)
                    ->where('from_step_id', $nextStep->id)
                    ->with('toStep:id,step_name')
                    ->get();
                return [
                    'type' => 'decision',
                    'steps' => $steps,
                ];
            case 'conditional':
                $steps = ApprovalTransition::where('flow_id', $flowId)
                    ->where('flow_version', $flowVersion)
                    ->where('from_step_id', $nextStep->id)
                    ->with('toStep:id,step_name')
                    ->get();
                
                if($nextStep->condition_source=='form'){
                    //表單欄位條件
                    $field = $nextStep->condition_field;
                    $value = $model->$field ?? session("condition_data.$field");//從session取得條件欄位值
                    if($value === true){
                        $value = 1;
                    }else if($value === false){
                        $value = 0;
                    }
                    //ddd($value);
                    if($value===null){
                        return;
                        throw new \Exception("找不到條件欄位: {$field}");
                    }

                    foreach ($steps as $step) {
                        //逐一比對條件
                        if(self::evaluateCondition($value, $step->condition_operator, $step->condition_value)){
                            $nextStep = ApprovalStep::find($step->to_step_id);
                            //echo "條件欄位: {$field}, 值: {$edge->condition_name }, 符合條件, 流向 {$nextStep->step_name} <br>";
                            if($doNext){
                                $edge = ApprovalTransition::where('flow_id', $flowId)
                                    ->where('flow_version', $flowVersion)
                                    ->where('from_step_id', $step->from_step_id)
                                    ->where('to_step_id', $step->to_step_id)
                                    ->first();
                                //ddd($edge->condition_name ?? null);
                                ApprovalLog::create([
                                    'request_id'   => $request->id,
                                    'step_id'      => $step->from_step_id,
                                    'assignment_id'=> null,
                                    'user_id'      => 0,
                                    'action'       => 'conditional',
                                    'comment'      => $edge->condition_name ?? null,
                                ]);
                            }
                            return self::GetNextStep($nextStep,$model,$request,$doNext);//遞迴到下一步
                        }
                    }


                    throw new \Exception("找不到符合條件的下一步驟 (欄位: {$field}, 值: {$value})");
                }else if($nextStep->condition_source=='api'){
                    //API回傳值條件
                    /* $apiUrl = $nextStep->api_url;
                    $response = Http::get($apiUrl);
                    if ($response->failed()) {
                        throw new \Exception("API 呼叫失敗: {$apiUrl}");
                    }
                    $data = $response->json();
                    $field = $nextStep->condition_field;
                    $value = data_get($data, $field);
                    if($value===null){
                        throw new \Exception("找不到條件欄位: {$field} (API回傳)");
                    }
                    foreach ($steps as $step) {
                        //逐一比對條件
                        $operator = $step->condition_operator;
                        $conditionValue = $step->condition_value;
                        if(self::evaluateCondition($value, $operator, $conditionValue)){
                            $nextStep = ApprovalStep::find($step->to_step_id);
                            return self::GetNextStep($nextStep);//遞迴到下一步
                        }
                    }
                    throw new \Exception("找不到符合條件的下一步驟 (欄位: {$field}, 值: {$value})"); */
                }

                /* return [
                    'type' => 'conditional',
                ]; */
            case 'api':
                return [
                    'type' => 'api',
                ];
            case 'end':
                return [
                    'type' => 'end',
                    'nextStep'  => $nextStep,
                    'stepRoles' => collect([]),
                ];
            default:
                //ddd($param);
                $userIds = self::getStepUserIds($param, $nextStep, true);
                //$userIds = self::getStepUserIds($request, $nextStep, true);
                return [
                    'type'      => 'normal',
                    'users'     => User::with('person.department', 'person.post')->whereIn('id', $userIds)->get(),
                    'nextStep'  => $nextStep,
                    'stepRoles' => ApprovalStepRole::where('step_id', $nextStep->id)->first(),
                ];
        }
    }

    //取得可退回節點
    public static function GetBackSteps($request)
    {
        //已完成或已結束
        if($request->status==3 || $request->status==4){
            return null;
        }
        $logs = ApprovalLog::where('request_id', $request->id)
            ->select('step_id', 'action', 'back_to_step_id', 'user_id')
            ->where('action', '!=', 'conditional')
            ->orderBy('id', 'desc')
            ->get();
        //假資料測試
        /* $logs = collect([
            ['step_id' => 'START', 'action' => 'submit',   'back_to_step_id' => null],
            ['step_id' => 'N1',    'action' => 'approved', 'back_to_step_id' => null],
            ['step_id' => 'N2',    'action' => 'approved', 'back_to_step_id' => null],
            ['step_id' => 'N3',    'action' => 'approved', 'back_to_step_id' => null],
            ['step_id' => 'N4',    'action' => 'back',     'back_to_step_id' => 'N1'],
            ['step_id' => 'N1',    'action' => 'approved', 'back_to_step_id' => null],
        ])->map(fn($item) => (object) $item)->reverse()->values(); */

        $collected = [];
        $backTarget = null;

        // 從最後一筆往前遍歷
        foreach ($logs as $log) {
            /* if ($log->action === 'back') {
                // 遇到 back，設定回退目標，這筆不收集
                $backTarget = $log->back_to_step_id;
                //echo "Step: {$log->step_id} 遇到 back，設定回退目標，這筆不收集<br>";
                continue;
            } */

            if ($log->action === 'back') {
                // 遇到退回，代表這一輪流程結束，停止收集
                break;
            }

            // 正常收集 approved 或 submit
            if ($log->action === 'approved' || $log->action === 'submit') {
                $collected[] = [
                    'step_id' => $log->step_id,
                    'user_id' => $log->user_id,
                ];
                // submit 收集後結束
                if ($log->action === 'submit') {
                    break;
                }
            }

            if ($backTarget !== null) {
                // 如果正在找回退目標
                if ($log->step_id === $backTarget) {
                    // 找到目標，停止搜尋 backTarget
                    $backTarget = null;
                    //echo "Step: {$log->step_id} 找到目標 <br>";
                    continue;
                }else{
                    // 還沒找到目標，跳過本筆
                    //echo "Step: {$log->step_id} 還沒找到目標，跳過本筆 <br>";
                    continue;
                }
            }

            // 正常收集 approved 或 submit
            if ($log->action === 'approved' || $log->action === 'submit') {
                $collected[] = [
                    'step_id' => $log->step_id,
                    'user_id' => $log->user_id,
                ];
                //echo "Step: {$log->step_id} 收集 <br>";
                // submit 收集後結束
                if ($log->action === 'submit') {
                    break;
                }
            }
        }

        $collected = array_reverse($collected);

        // 取得步驟名稱
        $stepIds = array_column($collected, 'step_id');
        $steps = ApprovalStep::whereIn('id', $stepIds)->get(['id', 'step_name'])->keyBy('id');

        // 組合回傳資料
        $result = [];
        $seen = [];
        foreach ($collected as $item) {
            $key = $item['step_id'] . '-' . $item['user_id'];
            if (isset($seen[$key])) {
                continue; // 已收集過，跳過
            }
            $seen[$key] = true;

            $stepName = $steps[$item['step_id']]->step_name ?? '';
            $user = User::find($item['user_id']);
            $result[] = [
                'step_id'   => $item['step_id'],
                'step_name' => $stepName,
                'user_name' => $user ? "$user->name($user->account_id)" : '',
            ];
        }
        /* $result = [];
        foreach ($collected as $item) {
            $stepName = $steps[$item['step_id']]->step_name ?? '';
            $user = User::find($item['user_id']);
            $result[] = [
                'step_id'   => $item['step_id'],
                'step_name' => $stepName,
                'user_name' => $user ? "$user->name($user->account_id)" : '',
            ];
        } */
        return $result;
    }

    //啟動流程
    public static function Start($slug, $model, $subject = null, $formData = null)
    {
        //ddd($formData);
        return DB::transaction(function () use ($slug, $model, $subject, $formData) {
            // 1.找流程最新版本
            $flow = self::GetFlow($slug);
            if (!$flow) throw new \Exception("流程不存在: {$slug}");

            // 2.起草點
            $startStep = self::findStartStep($flow);
            $submitAction = $formData->submitAction ?? 'submit';

            // 3.建立申請單
            $request = ApprovalRequest::create([
                'flow_id'           => $flow->id,
                'flow_version'      => $flow->current_version,
                'model_type'        => $model->getMorphClass(),
                'model_id'          => $model->getKey(),
                'area_no'           => $model->area_no ?? null,//將地區寫入方便判斷
                'subject'           => $subject,
                'status'            => 0, //草稿
                'current_step'      => $startStep->step_slug,
                'current_step_id'   => $startStep->id,
                'created_by'        => Auth::id(),
                'submitted_at'      => now(),
            ]);

            if($submitAction=='save'){
                $model->approval_requests_id = $request->id;
                $model->approval_status = 0;
                $model->save();
                return $request;
            }

            // 新建流程
            self::Create($request, $startStep, $model, $formData, $flow);

            // 4.寫入流程日誌
            /* $approvalLog = ApprovalLog::create([
                'request_id'   => $request->id,
                'step_id'      => $startStep->id,
                'assignment_id'=> null,
                'user_id'      => Auth::id(),
                'action'       => 'submit',
                'comment'      => $formData->comment ?? null,
            ]);
            //流程附加檔案
            if ($formData->filled('comment_attachments')) {
                File::syncFiles($approvalLog, $formData->comment_attachments, 'approval', 'attachments');
            }

            // 5.處理該步驟
            $next = self::GetNextStep($flow, $model, $request, true);
            $nextStep = $next['nextStep'];
            self::processStep($request, $nextStep, $model);
            //檢查節點是否要發送API
            self::checkApi($request, $startStep, $model);
            // 6.將申請單ID及狀態寫回表單
            $model->approval_requests_id = $request->id;
            $model->approval_status = 2;
            $model->save();
            $request->update([
                'status' => 2,
            ]); */
            return $request;
        });
    }

    // 新建流程
    private static function Create($request, $startStep, $model, $formData, $flow)
    {
        // 1. 寫入流程日誌
        $approvalLog = ApprovalLog::create([
            'request_id'   => $request->id,
            'step_id'      => $startStep->id,
            'assignment_id'=> null,
            'user_id'      => Auth::id(),
            'action'       => 'submit',
            'comment'      => $formData->comment ?? null,
        ]);

        // 2. 流程附加檔案
        if ($formData->filled('comment_attachments')) {
            File::syncFiles($approvalLog, $formData->comment_attachments, 'approval', 'attachments');
        }
        
        // 3. 將申請單 ID 及狀態寫回表單
        $model->update([
            'approval_status'      => 2, // 審核中
            'approval_requests_id' => $request->id,
        ]);

        // 4. 更新申請單狀態
        $request->update([
            'status' => 2, // 審核中
            'submitted_at' => now(),
        ]);

        // 5. 處理下一步驟
        $next = self::GetNextStep($flow, $model, $request, true);
        $nextStep = $next['nextStep'];
        self::processStep($request, $nextStep, $model);
//ddd(111);
        // 6. 檢查節點是否要發送 API
        self::checkApi($request, $startStep, $model);
        
    }

    // 處理流程
    public static function Process($uuid, $formData)
    {
        //ddd($formData);
        return DB::transaction(function () use ($uuid, $formData) {
            // 1.取得申請單及相關資料
            $request = ApprovalRequest::where('uuid', $uuid)->firstOrFail();
            $assignment = $request->lastMyAssignment();
            if($formData->submitAction == 'submit'){
                // 新建流程
                $startStep = $request->currentStep;
                $model = $request->model;
                if($assignment){
                    $assignment->update([
                        'status'    => ApprovalRequest::STATUS_APPROVED,
                    ]);
                }
                self::Create($request, $startStep, $model, $formData, 'start');
            }else{
                // 2.寫入流程日誌
                $approvalLog = ApprovalLog::create([
                    'request_id'        => $request->id,
                    'step_id'           => $request->current_step_id,
                    'assignment_id'     => $assignment ? $assignment->id : null,
                    'user_id'           => Auth::id(),
                    'action'            => $formData->approvalAction,
                    'back_to_step_id'   => $formData->approvalAction === 'back' ? $formData->backToStepId : null,
                    'comment'           => trim($formData->comment) === '' ? null : $formData->comment,
                ]);
                //附加檔案
                if ($formData->filled('comment_attachments')) {
                    File::syncFiles($approvalLog, $formData->comment_attachments, 'approval', 'attachments');
                }

                // 3.處理動作
                self::processAction($request, $formData, $assignment);
            }
            return $request;
        });
    }

 /*********************************************************************************************************/

    //處理動作
    private static function processAction($request, $formData, $assignment)
    {        
        /* if($formData->approvalAction=='add_approved' || $formData->approvalAction=='add_rejected'){
            $formData->approvalAction = 'approved';
        } */
        //判斷目前節點是否結束
        $userId = Auth::id();
        $action = $formData->approvalAction;
        $currentStep = $request->currentStep;
        $model = $request->model;

        //檢查會簽是否全部完成
        $allAccepted = true;
        if($currentStep->approval_type=='parallel'){
            //會簽,要等全部人員都簽核完才算結束
            $pendingCount = ApprovalAssignment::where('request_id', $request->id)
                ->where('step_id', $currentStep->id)
                ->where('status', ApprovalRequest::STATUS_PENDING)
                ->count();
            if($pendingCount>1){
                //還有其他人員沒簽核完
                $allAccepted = false;
            }
        }

        /*
        * approved和submit都是代表往下一階段走
        * back往回走
        * rejected結束流程
        * transfer,add_sign,inquiry停留在原節點
        */
        switch ($action) {
            case 'add_approved':// 加簽同意(往下走)
            case 'add_rejected':// 加簽不同意(往下走)    
                //ddd('加簽');
                $assignment->update([
                    'status' => ApprovalRequest::STATUS_APPROVED,
                    'acted_by'  => $userId,
                    'acted_at'  => now(),
                ]);
                $pendingCount = ApprovalAssignment::where('go_to_assignment_id', $assignment->go_to_assignment_id)
                        ->where('status', ApprovalRequest::STATUS_PENDING)
                        ->count();
                //ddd($pendingCount);
                // 全部加簽人都簽完，回到原 assignment
                if ($pendingCount === 0) {
                    $originAssignment = ApprovalAssignment::find($assignment->go_to_assignment_id);
                    if ($originAssignment && $originAssignment->status == ApprovalRequest::STATUS_ADD_SIGN) {
                        $originAssignment->update([
                            'status' => ApprovalRequest::STATUS_PENDING, // 讓原簽核人繼續簽核
                        ]);
                    }
                }
                return $request;
            case 'submit':// 提交(往下走)
            case 'approved':// 核准(往下走)    

                // 檢查是否為加簽結束
                /* if ($assignment && $assignment->go_to_assignment_id) {

                    $assignment->update([
                        'status' => ApprovalRequest::STATUS_APPROVED,
                    ]);
                    ddd($assignment);
                    // 檢查同一組 go_to_assignment_id 的 assignment 是否都簽完
                    $pendingCount = ApprovalAssignment::where('go_to_assignment_id', $assignment->go_to_assignment_id)
                        ->where('status', ApprovalRequest::STATUS_PENDING)
                        ->count();
                    if ($pendingCount === 0) {
                        // 全部加簽人都簽完，回到原 assignment
                        $originAssignment = ApprovalAssignment::find($assignment->go_to_assignment_id);
                        if ($originAssignment && $originAssignment->status == ApprovalRequest::STATUS_ADD_SIGN) {
                            $originAssignment->update([
                                'status' => ApprovalRequest::STATUS_PENDING, // 讓原簽核人繼續簽核
                            ]);
                        }
                    }
                    return $request;
                } */

                $next = self::GetNextStep($request, null, null, true);
                $nextStep = $next['nextStep'];
                $nextType = $next['type'];

                if ($assignment) {
                    $assignment->update([
                        'status'    => ApprovalRequest::STATUS_APPROVED,
                        'acted_by'  => $userId,
                        'acted_at'  => now(),
                    ]);
                }

                if(!$allAccepted){
                    //還有其他人員沒簽核完,不進入下一步
                    return $request;
                }
                if($nextType=='normal'){ //single, parallel, or
                    //正常流程,處理下一步
                    self::processStep($request, $nextStep, $model);
                    //檢查節點是否要發送API
                    self::checkApi($request, $currentStep, $model);
                }elseif($nextType=='end'){
                    //檢查節點是否要發送API
                    self::checkApi($request, $currentStep, $model);  
                    // END寫入流程日誌
                    /* ApprovalLog::create([
                        'request_id'        => $request->id,
                        'step_id'           => $nextStep->id,
                        'assignment_id'     => null,
                        'user_id'           => Auth::id(),
                        'action'            => 'finish',
                        'back_to_step_id'   => null,
                        'comment'           => null,
                    ]); */
                    $request->update([
                        'status'          => ApprovalRequest::STATUS_APPROVED,
                        'completed_at'    => now(),
                        'current_step'    => $nextStep->step_slug,
                        'current_step_id' => $nextStep->id,
                    ]);
                    $model->update([
                        'approval_status'    => ApprovalRequest::STATUS_APPROVED,
                    ]);                  
                    //檢查節點是否要發送API
                    self::checkApi($request, $nextStep, $model);  
                }
                return $request;

            case 'back':// 退回
                $backToStepId = $formData->backToStepId;
                $step = ApprovalStep::find($backToStepId);
                $assignment->update([
                    'status'    => ApprovalRequest::STATUS_BACK,
                    'acted_by'  => $userId,
                    'acted_at'  => now(),
                ]);
                self::processStep($request, $step, $model, $formData);
                return $request;

            case 'rejected':// 駁回：結束流程
                $assignment->update([
                    'status'    => ApprovalRequest::STATUS_REJECTED,
                    'acted_by'  => $userId,
                    'acted_at'  => now(),
                ]);
                $request->update([
                    'status'        => ApprovalRequest::STATUS_REJECTED,
                    'completed_at'  => now(),
                ]);
                $model->update([
                    'approval_status'    => ApprovalRequest::STATUS_REJECTED,
                ]);
                return $request;

            case 'transfer'://轉他人處理
                $assignment->update([
                    'status'    => ApprovalRequest::STATUS_TRANSFER,//已轉他人處理
                    'acted_by'  => $userId,
                    'acted_at'  => now(),
                ]);
                ApprovalAssignment::create([
                    'request_id'       => $request->id,
                    'step_id'          => $currentStep->id,
                    'assigned_user_id' => $formData->user,
                    'assigned_role_id' => null,
                    'area_no'          => $request->area_no,
                    'status'           => ApprovalRequest::STATUS_PENDING, // 待審核
                ]);
                return $request;

            case 'add_sign'://加簽
                $users = $formData->users;
                if(!$users){
                    throw new \Exception("請選擇加簽人員");
                }
                //ddd($users);
                $assignment->update([
                    'status'    => ApprovalRequest::STATUS_ADD_SIGN,//暫時擱著
                ]);
                foreach ($users as $addUserId) {
                    ApprovalAssignment::create([
                        'request_id'          => $request->id,
                        'step_id'             => $currentStep->id,
                        'assigned_user_id'    => $addUserId,
                        'assigned_role_id'    => null,
                        'area_no'             => $request->area_no,
                        'status'              => ApprovalRequest::STATUS_PENDING, // 待審核
                        'go_to_assignment_id' => $assignment->id, // 加簽結束後回到我
                    ]);
                }
                /* ApprovalAssignment::create([
                    'request_id'          => $request->id,
                    'step_id'             => $currentStep->id,
                    'assigned_user_id'    => $formData->user,
                    'assigned_role_id'    => null,
                    'area_no'             => $request->area_no,
                    'status'              => ApprovalRequest::STATUS_PENDING, // 待審核
                    'go_to_assignment_id' => $assignment->id, //加簽結束後回到我
                ]); */
                return $request;

            //case 'inquiry'://詢問意見


            default:
                throw new \Exception("未知的動作: {$action}");

        }
    }

    //處理步驟(到此步驟)
    private static function processStep($request, $step, $model = null, $formData = null)
    {
        // 更新 current_step 為當前步驟
        $originalStepId = $request->current_step_id;
        $request->update([
            'current_step'    => $step->step_slug,
            'current_step_id' => $step->id,
        ]);

        switch ($step->approval_type) {
            case 'start':
            case 'single':
            case 'parallel':
            case 'or':
                self::processStepAssignments($request, $step, $model, $formData, $originalStepId);
                $afterCount = ApprovalAssignment::where('request_id', $request->id)
                    ->where('step_id', $step->id)
                    ->count();

                // 如果沒人可簽且 can_skip，則自動往下
                if ($afterCount === 0 && $step->can_skip) {
                    $next = self::GetNextStep($request);
                    if (isset($next['nextStep'])) {
                        self::processStep($request, $next['nextStep'], $model, $formData);
                    }
                }
                break;

            case 'conditional'://只有啟動的時候會走這
                $next = self::GetNextStep($request);
                if (isset($next['nextStep'])) {
                    self::processStep($request, $next['nextStep'], $model, $formData);
                }
                break;
            case 'decision':
            case 'api':
            case 'end':
                $request->update([
                    'status' => ApprovalRequest::STATUS_APPROVED,
                    'completed_at' => now(),
                ]);
                $model->update([
                    'approval_status' => ApprovalRequest::STATUS_APPROVED,
                ]);
                break;

            default:
                // 其他未知類型可加例外處理
                throw new \Exception("未知的節點類型: {$step->approval_type}");
        }
    }

    //處理步驟的待簽人員
    private static function processStepAssignments($request, $step, $model = null, $formData = null, $originalStepId = null)
    {
        $areaNo = $model ? $model->area_no : $request->area_no;
        $backType = $formData->backType ?? null;
        //如果是退回到起草的話特別處理
        if($step->approval_type=='start'){
            ApprovalAssignment::create([
                'request_id'       => $request->id,
                'step_id'          => $step->id,
                'assigned_user_id' => $request->created_by,//起草人
                'assigned_role_id' => null,
                'area_no'          => $areaNo,
                'status'           => ApprovalRequest::STATUS_PENDING, // 待審核
                'go_to_step_id'    => $backType==1 ? $originalStepId : null,//返回我
            ]);
            return;
        }
        $userIds = self::getStepUserIds($request, $step, false);
        if (empty($userIds)) {
            if ($step->can_skip) {
                // 允許跳過，直接 return，不建立 assignment
                return;
            }
            throw new \Exception("步驟「{$step->step_name}」找不到任何簽核人，請聯絡管理員。");
        }

        //$stepRoles = ApprovalStepRole::where('step_id', $step->id)->get();
        // 建立指派記錄(待簽)
        foreach ($userIds as $userId) {
            ApprovalAssignment::create([
                'request_id'       => $request->id,
                'step_id'          => $step->id,
                'assigned_user_id' => $userId,
                'assigned_role_id' => null, //再看要不要移除
                'area_no'          => $areaNo,
                'status'           => ApprovalRequest::STATUS_PENDING, // 待審核
                'go_to_step_id'    => $backType==1 ? $originalStepId : null,//返回我
            ]);
        }
    }

/***取得資料******************************************************************************************************************/

    //取得起始步驟
    private static function findStartStep($flow)
    {
        $startStep = ApprovalStep::where('flow_id', $flow->id)
            ->where('flow_version', $flow->current_version)
            ->where('approval_type', 'start')
            ->first();
        return $startStep;
    }

    //取得下一步驟
    private static function findNextStep($flow, $fromStep)
    {
        return ApprovalTransition::findNextStep($flow->id, $flow->current_version, $fromStep->id);
    }

    //取得該步驟所有的人員
    private static function getStepUserIds($request, $step, $isPreviously=false)
    {
        $userIds = [];
        $model = $request->model;
        $stepRoles = ApprovalStepRole::where('step_id', $step->id)->get();
        $areaNo = $model->area_no ?? session('area_no') ?? Auth::user()->area_no;

        foreach ($stepRoles as $role) {
            switch ($role->role_type) {
                case 1: // 角色
                    $ids = User::query()
                        ->whereHas('roles', function ($q) use ($role) {
                            $q->where('roles.id', $role->role_id);
                        })
                        //如果有設定自動判斷地區
                        ->when($step->sync_area, function ($q) use ($areaNo) { //用所屬地區判斷
                            $q->where('area_no', $areaNo);
                        })
                        ->pluck('id')
                        ->toArray();
                    $userIds = array_merge($userIds, $ids);
                    break;

                case 2: // 指定用戶(目前禁用了)
                    if ($role->user_id) {
                        $userIds[] = $role->user_id;
                    }
                    break;

                case 3: // 表單欄位人員
                    //ddd($model->toArray());
                    $userId = $model ? data_get($model->toArray(), $role->form_field) : null;
                    if ($userId) {
                        $userIds[] = $userId;
                    }
                    break;

                case 4: // 特殊人員
                    switch ($role->special_user) {
                        case 1: // 起草人
                            if($request instanceof ApprovalRequest){
                                $userIds[] = $request->created_by;
                            }else{
                                $userIds[] = auth()->id();
                            }
                            break;
                        case 2: // 起草人直屬上司
                            if($request instanceof ApprovalRequest){
                                $creator = $request->creator;
                            }else{
                                $creator = auth()->user();
                            }
                            //ddd($request);
                            if ($creator && $creator->leader_id) {
                                $userIds[] = $creator->leader_id;
                            }else{
                                $userIds[] = auth()->user()->leader_id;
                            }
                            break;
                        case 3: // 上一節點直屬上司
                            // 找到目前 step 的上一個節點
                            $prevTransition = ApprovalTransition::where('flow_id', $step->flow_id)
                                ->where('flow_version', $step->flow_version)
                                ->where('to_step_id', $step->id)
                                ->orderByDesc('id')
                                ->first();
                            $prevStepId = $prevTransition->from_step_id;
                            $prevStep = ApprovalStep::find($prevStepId);

                            //如果是預先判斷的情況
                            //if($isPreviously){
                                $assignment_user_id = ApprovalAssignment::where('request_id', $request->id)
                                    ->where('step_id', $prevStepId)
                                    ->orderByDesc('id')
                                    ->value('assigned_user_id');
                                if ($assignment_user_id) {
                                    $user = User::find($assignment_user_id);
                                    $userIds[] = $user->leader_id;
                                }
                            /*}else{
                                // 找到上一節點最後簽核人
                                $lastLog = ApprovalLog::where('request_id', $request->id)
                                    ->where('step_id', $prevStepId)
                                    ->whereIn('action', ['approved', 'submit'])
                                    ->orderByDesc('id')
                                    ->first();
                                if ($lastLog) {
                                    $lastUser = User::find($lastLog->user_id);
                                    $userIds[] = $lastUser->leader_id;
                                }
                            }*/
                            break;
                    }
                    break;
            }
        }

        // 如果是 single 只取一個
        if ($step->approval_type === 'single' && count($userIds) > 1) {
            $userIds = [ $userIds[0] ];
        }

        return array_unique($userIds);
    }

    //找到下一個轉移
    private static function findNextTransition($request, $step, $formData = [])
    {
        $transitions = ApprovalTransition::where('flow_id', $request->flow_id)
            ->where('flow_version', $request->flow_version)
            ->where('from_step_id', $step->id)
            ->get();

        foreach ($transitions as $transition) {
            if (self::evaluateCondition($transition, $request, $formData)) {
                return $transition;
            }
        }

        return null;
    }

/***API******************************************************************************************************************/

    //檢查節點是否要發送API
    private static function checkApi($request, $step, $model = null)
    {
        //未勾選擇跳過
        if (!$step->send_api) {
            return;
        }
        // 1. 處理 URL
        $relativeUrl = self::replacePlaceholders($request, $step, $step->api_url, $model);
        if (!str_starts_with($relativeUrl, 'http')) {
            $baseUrl = config('app.url');
            $url = rtrim($baseUrl, '/') . '/' . ltrim($relativeUrl, '/');
            $isInternal = true;
        } else {
            $url = $relativeUrl;
            $isInternal = false;
        }
        // 2. 處理 Params (通常存 JSON)
        $params = [];
        if ($step->api_params) {
            $params = self::replacePlaceholders($request, $step, $step->api_params, $model);//轉換變數
            $params = json_decode($params, true);
        }
        // 3. 發送 API
        $method = $step->api_method ?? 'POST';

        try {
            if($isInternal){
                //內部API用模擬請求方式
                $request = Request::create($relativeUrl, $method, $params);
                $response = Route::dispatch($request);
            }else{
                //dispatch(function() use ($method, $url, $params) {
                    switch ($method) {
                        case 'GET':
                            $response = Http::timeout(10)->get($url, $params);
                            break;
                        case 'POST':
                            $response = Http::timeout(10)->post($url, $params);
                            break;
                        case 'PUT':
                            $response = Http::timeout(10)->put($url, $params);
                            break;
                        case 'DELETE':
                            $response = Http::timeout(10)->withBody(json_encode($params), 'application/json')->delete($url);
                            break;
                    }
                //});
            }
        } catch (\Exception $e) {
            throw new \Exception("API 呼叫失敗: " . $e->getMessage());
        }
    }

    //將變數換成實際值
    private static function replacePlaceholders($request, $step, $data, $model)
    {
        if (is_string($data)) {
            return preg_replace_callback('/\$\{([a-zA-Z0-9_\.]+)\}/', function ($matches) use ($model, $request, $step) {
                $path = explode('.', $matches[1]);
                $first = $path[0];

                // 第一層決定來源
                $source = match ($first) {
                    'model'   => $model, //${model.id}
                    'request' => $request,//${request.id}
                    'step'    => $step,
                    'user'    => Auth::user(),
                    'creator' => $request->creator,
                    default   => null
                };

                if (!$source) return $matches[0];

                array_shift($path);
                foreach ($path as $field) {
                    if (is_object($source) && isset($source->$field)) {
                        $source = $source->$field;
                    } elseif (is_array($source) && isset($source[$field])) {
                        $source = $source[$field];
                    } else {
                        throw new \Exception("{$first}不存在{$field}欄位");
                        //return $matches[0]; // 找不到 → 保留原樣
                    }
                }

                return $source;
            }, $data);
        }

        if (is_array($data)) {
            foreach ($data as $k => $v) {
                $data[$k] = self::replacePlaceholders($request, $step, $v, $model);
            }
            return $data;
        }

        return $data;
    }

    //評估條件
    private static function evaluateCondition($value, $operator, $expectedValue)
    {
        return match ($operator) {
            '='  => $value == $expectedValue,
            '!=' => $value != $expectedValue,
            '>'  => $value >  $expectedValue,
            '<'  => $value <  $expectedValue,
            '>=' => $value >= $expectedValue,
            '<=' => $value <= $expectedValue,
            default => false,
        };
    }

















/*********************************************************************************************************************************/


    //將定義轉成步驟
    public static function DefToStep($flowId, $updateCurrent = false)
    {
        $flow = ApprovalFlow::findOrFail($flowId);
        $definition = $flow->flow_definition;
        $version = $flow->current_version;

        DB::transaction(function () use ($flow, $definition, $version, $updateCurrent) {

            $stepMap = []; // slug -> id

            // 1. 建立 steps
            foreach ($definition['nodes'] as $index => $node) {
                $api = false;
                if($node['data']['type']=='conditional'){
                    if (($node['data']['conditionSource'] ?? null) === 'api') {
                        $api = true;
                    }
                }else{
                    if (!empty($node['data']['sendApi'])) {
                        $api = true;
                    }
                }
                $step = ApprovalStep::create([
                    'flow_id'       => $flow->id,
                    'flow_version'  => $version,
                    'step_slug'     => $node['id'],
                    'step_name'     => $node['data']['label'] ?? $node['id'],
                    'approval_type' => $node['data']['type'] ?? 'single',
                    'sync_area'     => $node['data']['areaAuto'] ?? false,
                    'can_skip'      => $node['data']['canSkip'] ?? false,
                    'send_api'      => $node['data']['sendApi'] ?? false,
                    'api_method'    => $api ? ($node['data']['apiMethod'] ?? null) : null,
                    'api_url'       => $api ? ($node['data']['apiUrl'] ?? null) : null,
                    'api_params'    => $api ? ($node['data']['apiParams'] ?? null) : null,
                    'api_comment'   => $api ? ($node['data']['apiComment'] ?? null) : null,
                    'condition_source'  => $node['data']['type'] === 'conditional' ? ($node['data']['conditionSource'] ?? null) : null,
                    'condition_field'   => $node['data']['type'] === 'conditional' ? ($node['data']['conditionField'] ?? null) : null,
                ]);

                $stepMap[$node['id']] = $step->id;

                // 2. 建立 step roles (只有 single/parallel/or)
                if (in_array($step->approval_type, ['single','parallel','or'])) {
                    // parallel/or 節點有 roles 陣列
                    if (isset($node['data']['roles']) && is_array($node['data']['roles'])) {
                        foreach ($node['data']['roles'] as $role) {
                            ApprovalStepRole::create([
                                'step_id'   => $step->id,
                                'role_type' => 1, // 角色
                                'role_id'   => $role['id'] ?? null,
                                'user_id'   => null,
                                'form_field'=> null,
                                'special_user'=> null,
                            ]);
                        }
                    } else {
                        // 單一 approverType
                        $approverType = (int)($node['data']['approverType'] ?? 1);
                        $stepRoleData = [
                            'step_id'   => $step->id,
                            'role_type' => $approverType,
                            'role_id'   => null,
                            'user_id'   => null,
                            'form_field'=> null,
                            'special_user'=> null,
                        ];
                        switch ($approverType) {
                            case 1: $stepRoleData['role_id'] = $node['data']['roleId'] ?? null; break;// 角色
                            case 2: $stepRoleData['user_id'] = $node['data']['userId'] ?? null; break;// 指定用戶
                            case 3: $stepRoleData['form_field'] = $node['data']['fieldName'] ?? null; break;// 表單欄位
                            case 4: $stepRoleData['special_user'] = $node['data']['specialUser'] ?? null; break;// 特殊人員
                        }
                        ApprovalStepRole::create($stepRoleData);
                    }
                }
            }

            //ddd($definition['edges']);
            // 3. 建立 transitions
            foreach ($definition['edges'] as $edge) {
                $from = $stepMap[$edge['source']] ?? null;
                $to = $stepMap[$edge['target']] ?? null;
                if (!$from || !$to) continue;

                $conditionValue = null;
                $conditionField = null;
                $conditionSource = null;
                $conditionOperator = null;
                $conditionName = $edge['data']['text'] ?? null;
                //ddd($conditionName);
                //$conditionName = null;

                // 如果來源是 conditional 節點
                $fromNode = collect($definition['nodes'])->firstWhere('id', $edge['source']);
                if ($fromNode && ($fromNode['data']['type'] ?? '') === 'conditional') {
                    $conditionSource = $fromNode['data']['conditionSource'] ?? null;
                    $conditionField = $fromNode['data']['conditionField'] ?? null;

                    // 從 conditions 內找到對應 edge 的設定
                    $cond = collect($fromNode['data']['conditions'] ?? [])
                        ->firstWhere('id', $edge['id']);
                    if ($cond) {
                        $raw = $cond['value'] ?? null;

                        // 解析 operator 與 value
                        if ($raw !== null) {
                            if (preg_match('/^(>=|<=|>|<|!=|==)/', $raw, $matches)) {
                                $conditionOperator = $matches[1] === '==' ? '=' : $matches[1];
                                $conditionValue = substr($raw, strlen($matches[1]));
                            } else {
                                $conditionOperator = '=';
                                $conditionValue = $raw;
                            }
                        }
                    }
                }

                ApprovalTransition::create([
                    'flow_id'           => $flow->id,
                    'flow_version'      => $version,
                    'from_step_id'      => $from,
                    'to_step_id'        => $to,
                    //'condition_source'  => $conditionSource,
                    //'condition_field'   => $conditionField,
                    'condition_operator'=> $conditionOperator,
                    'condition_value'   => $conditionValue,
                    'condition_name'    => $conditionName,
                ]);
            }
        });
    }
}
