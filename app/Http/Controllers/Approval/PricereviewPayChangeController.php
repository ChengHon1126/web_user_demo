<?php
/*
    價審單付款辦法審批
    @author System
    @date 2026-01-14
*/

namespace App\Http\Controllers\Approval;

use App\Http\Controllers\FlowController;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Actions\Common\Flow;
use App\Enums\Area;
use App\Models\User;
use App\Models\ApprovalRequest;
use App\Models\WMS\PricereviewPay;
use App\Models\WMS\PricereviewMain;
use App\Models\WMS\ContractNewApply;
use App\Models\WMS\ContractNewApplyPay;
use App\Models\WMS\ContractRenewApply;
use App\Models\WMS\ContractRenewApplyPay;
use App\Models\PricereviewPayChange;

class PricereviewPayChangeController extends FlowController implements HasMiddleware
{
    const FLOW_SLUG   = 'PricereviewPayChange';
    const FLOW_HEIGHT = '250px';
    const FLOW_SCROLL = false;
    const FLOW_TITLE  = '價審單付款辦法變更';
    const FLOW_VIEW   = 'pages.approval.pricereview_pay_change.index';
    const FLOW_JS     = 'approval/pricereview_pay_change';

    //權限
    public static function middleware(): array
    {
        return [
            //new Middleware('permission:menu.xxxx.view',    only: ['index']),
            //new Middleware('permission:menu.xxxx.create',  only: ['create', 'store']),
            //new Middleware('permission:menu.xxxx.edit',    only: ['edit', 'update']),
            //new Middleware('permission:menu.xxxx.delete',  only: ['destroy']),
        ];
    }

    //顯示
    public function show($id)
    {
        // 這裡的 $id 是 PricereviewPayChange 的 ID（model_id）
        $changeRecord = PricereviewPayChange::findOrFail($id);
        
        // 取得價審單資料
        // $pricereviewMain = PricereviewMain::findOrFail($changeRecord->mid);
        extract($this->get_form_data($changeRecord->mid));
        session(['condition_data' => [
            'is_renovate' => $is_renovate,
        ]]);
        

        return $this->showApprovalForm($changeRecord, [
            'mainData' => [
                'mid'                   => $changeRecord->mid,
                'change_reason'         => $changeRecord->change_reason,
                'pay_records'           => collect($changeRecord->changed_pay_records)->sortBy('pay_kind')->values()->toArray(),
                'original_pay_records'  => collect($changeRecord->original_pay_records)->sortBy('pay_kind')->values()->toArray(),
                'changed_pay_records'   => collect($changeRecord->changed_pay_records)->sortBy('pay_kind')->values()->toArray(),
            ],
            //下拉選項
            'options' => [
                'pay_kinds' => $this->getPayKindOptions(),
            ],
        ]);
    }

    //新增（發起變更申請）
    public function create(Request $request)
    {
        $mid = $request->input('mid');
        
        if (!$mid) {
            return redirect()->back()->with('error', '請提供價審單 ID');
        }
        
        // 取得價審單資料
        $pricereviewMain = PricereviewMain::findOrFail($mid);
        
        // 取得該價審單的所有付款記錄（按款別排序）
        $payRecords = PricereviewPay::where('mid', $mid)
            ->orderBy('pay_kind')
            ->get();
        
        if ($payRecords->isEmpty()) {
            return redirect()->back()->with('error', '該價審單沒有付款記錄');
        }
        
        // 整理付款記錄為陣列格式
        $payRecordsArray = $payRecords->map(function($record) {
            return [
                'id'                  => $record->id,
                'pay_kind'            => $record->pay_kind,
                'pay_scale'           => $record->pay_scale,
                'pay_amount'          => $record->pay_amount,
                'pay_period'          => $record->pay_period,
                'installment_periods' => $record->installment_periods,
                'condition_name'      => $record->condition_name,
                'condition_date'      => $record->condition_date,
                'pay_note'            => $record->pay_note,
            ];
        })->toArray();
        
        return $this->createApprovalForm([
            //主資料
            'mainData' => [
                'mid'          => $mid,
                'pay_records'  => $payRecordsArray,
                'change_reason' => '',
            ],
            //下拉選項
            'options' => [
                'pay_kinds' => $this->getPayKindOptions(),
            ],
        ]);
    }

    //建立審批申請
    public function store(Request $request)
    {
        $request->validate([
            'mid' => 'required|integer',
            'pay_records' => 'required|array',
            'pay_records.*.id' => 'required|integer',
            'pay_records.*.pay_kind' => 'required',
            'pay_records.*.pay_scale' => 'required|numeric',
            'pay_records.*.pay_amount' => 'required|numeric',
            'change_reason' => 'required|string|max:1000',
        ], [
            'pay_records.required' => '付款記錄必填',
            'change_reason.required' => '變更原因必填',
        ]);
        
        return $this->storeApprovalForm($request, [
            // 建立 PricereviewPayChange 模型（先保存以獲得 ID）
            'createModel' => function($request) {
                $user = Auth::user();
                
                // 驗證價審單是否存在
                $pricereviewMain = PricereviewMain::findOrFail($request->mid);
                
                // 取得原始付款記錄（從資料庫）
                $originalPayRecords = PricereviewPay::where('mid', $request->mid)
                    ->orderBy('pay_kind')
                    ->get()
                    ->keyBy('id')
                    ->map(function($record) {
                        return [
                            'id'                  => $record->id,
                            'pay_kind'            => $record->pay_kind,
                            'pay_scale'           => $record->pay_scale,
                            'pay_amount'          => $record->pay_amount,
                            'pay_period'          => $record->pay_period,
                            'installment_periods' => $record->installment_periods,
                            'condition_name'      => $record->condition_name,
                            'condition_date'      => $record->condition_date,
                            'pay_note'            => $record->pay_note,
                        ];
                    })
                    ->toArray();
                
                // 整理變更後的付款記錄資料（以 ID 為鍵）
                $changedPayRecords = [];
                foreach ($request->pay_records as $record) {
                    // 將比例統一轉換為百分比格式（0-100）
                    $payScale = (float)$record['pay_scale'];
                    if ($payScale <= 1) {
                        // 如果是小數格式（0-1），轉換為百分比格式
                        $payScale = $payScale * 100;
                    }
                    
                    $changedPayRecords[$record['id']] = [
                        'id'                  => $record['id'],
                        'pay_kind'            => $record['pay_kind'],
                        'pay_scale'           => number_format($payScale, 4, '.', ''),
                        'pay_amount'          => $record['pay_amount'],
                        'pay_period'          => $record['pay_period'] ?? null,
                        'installment_periods' => $record['installment_periods'] ?? null,
                        'condition_name'      => $record['condition_name'] ?? null,
                        'condition_date'      => $record['condition_date'] ?? null,
                        'pay_note'            => $record['pay_note'] ?? null,
                    ];
                }
                
                // 取得區域編號（從價審單的合約）
                $area_no = Area::noShort($pricereviewMain->area); 
                if (empty($area_no)) {
                    // 如果價審單沒有區域，嘗試從使用者取得
                    $userAreas = $user->areas->pluck('area_no')->toArray();
                    $area_no = !empty($userAreas) ? $userAreas[0] : '--';
                }
                
                // 建立並保存 PricereviewPayChange 記錄（先不設定 approval_requests_id）
                $changeRecord = PricereviewPayChange::create([
                    'mid'                   => $request->mid,
                    'approval_requests_id'  => null, // 透過多態關聯，無需手動設定
                    'area_no'               => $area_no,
                    'change_reason'         => $request->change_reason,
                    'original_pay_records'  => $originalPayRecords,
                    'changed_pay_records'   => $changedPayRecords,
                    'created_by'            => $user->account_id,
                ]);
                
                return $changeRecord;
            },
            // 自訂主旨
            'subject' => function($model, $request) {
                $pricereviewMain = PricereviewMain::findOrFail($model->mid);
                $contractno = $pricereviewMain->contractno;
                $company = $pricereviewMain->company;
                return self::FLOW_TITLE . "：{$contractno}-{$company}";
            },
            // 註：透過多態關聯（ApprovalRequest 的 model_type 和 model_id）即可查詢
            // 無需使用 afterStart 回調手動更新 approval_requests_id
        ]);
    }

    //更新（審批流程）
    public function update(Request $formData, $uuid)
    {
        return $this->updateApprovalForm($formData, $uuid, [
            // 只有在 START 狀態時才更新模型資料
            'updateModel' => function($model, $request) {
                $approval = $model->approvalRequest;
                
                // 只有在 START 狀態時才允許更新表單欄位
                if ($approval->current_step === 'START') {
                    $user = Auth::user();
                    
                    // 驗證價審單是否存在
                    $pricereviewMain = PricereviewMain::findOrFail($request->mid);
                    
                    // 取得原始付款記錄（從資料庫）
                    $originalPayRecords = PricereviewPay::where('mid', $request->mid)
                        ->orderBy('pay_kind')
                        ->get()
                        ->keyBy('id')
                        ->map(function($record) {
                            return [
                                'id'                  => $record->id,
                                'pay_kind'            => $record->pay_kind,
                                'pay_scale'           => $record->pay_scale,
                                'pay_amount'          => $record->pay_amount,
                                'pay_period'          => $record->pay_period,
                                'installment_periods' => $record->installment_periods,
                                'condition_name'      => $record->condition_name,
                                'condition_date'      => $record->condition_date,
                                'pay_note'            => $record->pay_note,
                            ];
                        })
                        ->toArray();
                    
                    // 整理變更後的付款記錄資料（以 ID 為鍵）
                    $changedPayRecords = [];
                    foreach ($request->pay_records as $record) {
                        // 將比例統一轉換為百分比格式（0-100）
                        $payScale = (float)$record['pay_scale'];
                        if ($payScale <= 1) {
                            // 如果是小數格式（0-1），轉換為百分比格式
                            $payScale = $payScale * 100;
                        }
                        
                        $changedPayRecords[$record['id']] = [
                            'id'                  => $record['id'],
                            'pay_kind'            => $record['pay_kind'],
                            'pay_scale'           => number_format($payScale, 4, '.', ''),
                            'pay_amount'          => $record['pay_amount'],
                            'pay_period'          => $record['pay_period'] ?? null,
                            'installment_periods' => $record['installment_periods'] ?? null,
                            'condition_name'      => $record['condition_name'] ?? null,
                            'condition_date'      => $record['condition_date'] ?? null,
                            'pay_note'            => $record['pay_note'] ?? null,
                        ];
                    }
                    
                    // 取得區域編號（從價審單的合約）
                    $area_no = Area::noShort($pricereviewMain->area); 
                    if (empty($area_no)) {
                        // 如果價審單沒有區域，嘗試從使用者取得
                        $userAreas = $user->areas->pluck('area_no')->toArray();
                        $area_no = !empty($userAreas) ? $userAreas[0] : '--';
                    }
                    
                    // 更新主表資料
                    $model->update([
                        'change_reason'         => $request->change_reason,
                        'original_pay_records'  => $originalPayRecords,
                        'changed_pay_records'   => $changedPayRecords,
                        'area_no'               => $area_no,
                    ]);
                }
            }
        ]);
    }

    protected function get_form_data($pricereviewMainId = null){
        return [
          'is_renovate' => $this->getIsRenovate($pricereviewMainId),
        ];
    }

      private function getIsRenovate($pricereviewMainId)
    {
        $main = PricereviewMain::where('id', $pricereviewMainId)->first();
        if($main->ekind == '新梯'){
            return 0;
        }
        else if($main->ekind == '汰改' || $main->ekind == '加裝'){
            return 1;
        }
        else{
            return 0;
        }
    }


    /**
     * 取得款別選項
     */
    protected function getPayKindOptions(): array
    {
        return [
            '1' => '1.訂金',
            '2' => '2.二次款',
            '3' => '3.貨到工地款',
            '4' => '4.其他',
            '5' => '5.安裝完畢款',
            '6' => '6.試車款',
            '7' => '7.尾款',
        ];
    }

    /**
     * 取得款別名稱
     */
    protected function getPayKindName($payKind): string
    {
        $options = $this->getPayKindOptions();
        return $options[$payKind] ?? '未知';
    }

    /**
     * API：更新付款記錄（從 pricereview_pay_changes 表讀取變更記錄並更新）
     * 
     * @param int $mid PricereviewMain 的 ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function updatePay($id)
    {
        try {
            \Log::info('開始透過 API 更新付款辦法', [
                'change_record_id' => $id,
                'requested_by'     => Auth::id(),
            ]);

    
            // 查找變更記錄
            $changeRecord = PricereviewPayChange::findOrFail($id);
            $mid = $changeRecord->mid;
            
            if (!$changeRecord) {
                return response()->json([
                    'success' => false,
                    'message' => "找不到該變更記錄",
                    'id' => $id,
                ], 404);
            }
            
            // 取得變更後的付款記錄（JSON 自動解析為陣列）
            $changedRecords = $changeRecord->changed_pay_records;
            
            if (!is_array($changedRecords) || empty($changedRecords)) {
                return response()->json([
                    'success' => false,
                    'message' => '變更記錄資料格式錯誤或為空',
                ], 400);
            }
            
            // 使用資料庫交易確保資料一致性
            DB::beginTransaction();
            
            try {
                $updatedCount = 0;
                $contractApplyPayUpdatedCount = 0;
                $contractRenewApplyPayUpdatedCount = 0;
                $errors = [];
                
                // 取得價審單主檔（用於判斷 ekind）
                $pricereviewMain = PricereviewMain::findOrFail($mid);
                
                // 取得 contract_apply_id（用於更新 contract_new_apply_pays 或 contract_renew_apply_pays）
                // 找出 id 最大的一筆
                $contractNewApply = ContractNewApply::where('mid', $mid)
                    ->orderBy('id', 'desc')
                    ->first();
                $contractNewApplyId = $contractNewApply ? $contractNewApply->id : null;
                
                $contractRenewApply = ContractRenewApply::where('mid', $mid)
                    ->orderBy('id', 'desc')
                    ->first();
                $contractRenewApplyId = $contractRenewApply ? $contractRenewApply->id : null;
                
                // 批量更新付款記錄
                foreach ($changedRecords as $recordId => $data) {
                    $payRecord = PricereviewPay::find($data['id']);
                    
                    if (!$payRecord) {
                        $errors[] = "付款記錄 ID {$data['id']} 不存在";
                        continue;
                    }
                    
                    // 確認該記錄屬於指定的 mid
                    if ($payRecord->mid != $changeRecord->mid) {
                        $errors[] = "付款記錄 ID {$data['id']} 不屬於該價審單";
                        continue;
                    }
                    
                    $payRecord->update([
                        'pay_kind'            => $data['pay_kind'],
                        'pay_scale'           => $data['pay_scale'],
                        'pay_amount'          => $data['pay_amount'],
                        'pay_period'          => $data['pay_period'] ?? null,
                        'installment_periods' => $data['installment_periods'] ?? null,
                        'condition_name'      => $data['condition_name'] ?? null,
                        'condition_date'      => $data['condition_date'] ?? null,
                        'pay_note'            => $data['pay_note'] ?? null,
                    ]);
                    
                    $updatedCount++;
                    
                    // 同步更新 contract_new_apply_pays 表（新梯）
                    if ($pricereviewMain->ekind == '新梯' && $contractNewApplyId) {
                        $contractApplyPay = ContractNewApplyPay::where('mid', $mid)
                            ->where('contract_apply_id', $contractNewApplyId)
                            ->where('pay_kind', $data['pay_kind'])
                            ->first();
                        
                        if ($contractApplyPay) {
                            $contractApplyPay->update([
                                'pay_scale'      => $data['pay_scale'],
                                'pay_amount'     => $data['pay_amount'],
                                'pay_period'     => $data['pay_period'] ?? '0',
                                'condition_name' => $data['condition_name'] ?? null,
                                'condition_date' => $data['condition_date'] ?? 0,
                                'updated_by'     => Auth::user()->account_id,
                                'updated_at'     => now(),
                            ]);
                            $contractApplyPayUpdatedCount++;
                        }
                    }
                    // 同步更新 contract_renew_apply_pays 表（汰改）
                    else if ($pricereviewMain->ekind == '汰改' && $contractRenewApplyId) {
                        $contractRenewApplyPay = ContractRenewApplyPay::where('mid', $mid)
                            ->where('contract_apply_id', $contractRenewApplyId)
                            ->where('pay_kind', $data['pay_kind'])
                            ->first();
                        
                        if ($contractRenewApplyPay) {
                            // 計算分期金額（如果有分期）
                            $installmentAmount = 0;
                            if (!empty($data['installment_periods']) && $data['installment_periods'] > 0) {
                                $installmentAmount = intval($data['pay_amount'] / $data['installment_periods']);
                            }
                            
                            $contractRenewApplyPay->update([
                                'pay_scale'          => $data['pay_scale'],
                                'pay_amount'         => $data['pay_amount'],
                                'pay_period'         => $data['pay_period'] ?? 0,
                                'condition_date'     => $data['condition_date'] ?? 0,
                                'installment_periods' => $data['installment_periods'] ?? 0,
                                'installment_amount'  => $installmentAmount,
                                'updated_by'          => Auth::user()->account_id,
                                'updated_at'          => now(),
                            ]);
                            $contractRenewApplyPayUpdatedCount++;
                        }
                    }
                }
                
                // 記錄 API 執行時間
                $changeRecord->update([
                    'update_api_at' => now(),
                ]);

                // 更新價審單主檔
                $pricereviewMain->update([
                    'change_payment_reason' => $changeRecord->change_reason,
                ]);
                
                DB::commit();
                
                \Log::info('付款辦法已透過 API 更新', [
                    'change_record_id'    => $changeRecord->id,
                    'approval_requests_id' => $changeRecord->approval_requests_id,
                    'mid'                 => $mid,
                    'ekind'               => $pricereviewMain->ekind,
                    'updated_count'       => $updatedCount,
                    'contract_apply_pay_updated_count' => $contractApplyPayUpdatedCount,
                    'contract_renew_apply_pay_updated_count' => $contractRenewApplyPayUpdatedCount,
                    'errors'              => $errors,
                    'updated_by'          => Auth::id(),
                ]);
                
                $syncMessage = '';
                if ($contractApplyPayUpdatedCount > 0) {
                    $syncMessage .= "，同步更新 {$contractApplyPayUpdatedCount} 筆新梯合約申請付款記錄";
                }
                if ($contractRenewApplyPayUpdatedCount > 0) {
                    $syncMessage .= "，同步更新 {$contractRenewApplyPayUpdatedCount} 筆汰改合約申請付款記錄";
                }
                
                return response()->json([
                    'success'          => true,
                    'message'          => "成功更新 {$updatedCount} 筆付款記錄" . $syncMessage,
                    'mid'              => $mid,
                    'updated_count'    => $updatedCount,
                    'contract_apply_pay_updated_count' => $contractApplyPayUpdatedCount,
                    'contract_renew_apply_pay_updated_count' => $contractRenewApplyPayUpdatedCount,
                    'errors'           => $errors,
                    'change_record_id' => $changeRecord->id,
                    'approval_id'      => $changeRecord->approval_requests_id,
                ]);
                
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
            
        } catch (\Exception $e) {
            \Log::error('付款辦法更新失敗', [
                'change_record_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => '更新失敗：' . $e->getMessage(),
            ], 500);
        }
    }
}
