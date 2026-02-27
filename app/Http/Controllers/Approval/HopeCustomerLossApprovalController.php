<?php
/*
    有望客戶流失報告審批
    @author System
    @date 2025-12-11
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
use App\Models\HopeCustomerLoss;
use App\Models\WMS\PricereviewMain;
use App\Models\WMS\HopeElevatorCustomer;

class HopeCustomerLossApprovalController extends FlowController implements HasMiddleware
{
    const FLOW_SLUG   = 'HopeCustomerLoss';
    const FLOW_HEIGHT = '80px';
    const FLOW_SCROLL = false;
    const FLOW_TITLE  = '有望客戶流失報告';
    const FLOW_VIEW   = 'pages.approval.hope_customer_loss.index';
    const FLOW_JS     = 'approval/hope_customer_loss';

    //權限
    public static function middleware(): array
    {
        return [
            //new Middleware('permission:menu.6004.view',    only: ['index']),
            //new Middleware('permission:menu.6004.create',  only: ['create', 'store']),
            //new Middleware('permission:menu.6004.edit',    only: ['edit', 'update']),
            //new Middleware('permission:menu.6004.delete',  only: ['destroy']),
        ];
    }

    //顯示
    public function show($id)
    {
        $model = HopeCustomerLoss::with([
            'pricereviewMain',
            'pricereviewMain.pricereviewItemsGroupA',
            'approvalRequest.currentUsers.user'
        ])->where('id', $id)->notDeleted()->firstOrFail();
        
        // 取得有望客戶資料
        $hopeCustomer = $model->pricereviewMain;
        
        // 取得表單資料
        $formData = $this->get_form_data($model->contractno);
        
        // 計算總台數
        $totalUnits = 0;
        if ($hopeCustomer && $hopeCustomer->pricereviewItemsGroupA) {
            $totalUnits = $hopeCustomer->pricereviewItemsGroupA->sum('item_qty');
        }
        
        // 處理日期格式
        $lossDate = $model->loss_date ? $model->loss_date->format('Y-m-d') : '';
        $predealDate = $model->predeal_date ? $model->predeal_date->format('Y-m-d') : '';
        
        // 取得營業員顯示名稱
        $salesmanDisplay = '';
        if ($model->salesman) {
            $salesmanUser = User::where('account_id', $model->salesman)->first();
            $salesmanDisplay = $salesmanUser ? "{$salesmanUser->name}({$salesmanUser->account_id})" : $model->salesman;
        }
        
        // 區域顯示
        $areaText = '';
        try {
            if ($model->area_no) {
                $areaEnum = Area::from($model->area_no);
                $areaText = $areaEnum->label();
            }
        } catch (\Exception $e) {
            $areaText = $model->area_no;
        }
        
        return $this->showApprovalForm($model, [
            'mainData' => [
                'contractno'        => $model->contractno,
                'ekind'             => $model->ekind,
                'salesman'          => $model->salesman,
                'salesman_display'  => $salesmanDisplay,
                'customer_rank'     => $model->customer_rank,
                'customer_name'     => $model->customer_name,
                'case_name'         => $model->case_name,
                'predeal_date'      => $predealDate,
                'loss_date'         => $lossDate,
                'loss_reason'       => $model->loss_reason,
                'note'              => $model->note,
                'area_no'           => $model->area_no,
                'area_text'         => $areaText,
                'city'              => $model->city,
                'region'            => $model->region,
                'address'           => $model->address,
                'price_lowest'      => $model->price_lowest,
                'total_units'       => $totalUnits,
            ],
            //下拉選項
            'options' => [
                'loss_reasons' => HopeCustomerLoss::getLossReasonOptions(),
            ],
        ]);
    }

    //新增
    public function create(Request $request)
    {
        $contractno = $request->input('contractno', '');
        
        // 取得表單資料
        $formData = $this->get_form_data($contractno);
        $hopeCustomer = $formData['hopeCustomer'];
        $totalUnits = $formData['totalUnits'];
        
        // 取得營業員顯示名稱
        $salesmanDisplay = '';
        if ($hopeCustomer && $hopeCustomer->person) {
            $salesmanUser = User::where('account_id', $hopeCustomer->person)->first();
            $salesmanDisplay = $salesmanUser ? "{$salesmanUser->name}({$salesmanUser->account_id})" : $hopeCustomer->person;
        }
        
        // 處理預計成交日格式
        $predealDate = '';
        if ($hopeCustomer && $hopeCustomer->predeal_date) {
            $predealDate = date('Y-m-d', strtotime($hopeCustomer->predeal_date));
        }
        
        return $this->createApprovalForm([
            //主資料
            'mainData' => [
                'contractno'        => $contractno,
                'ekind'             => $hopeCustomer ? $hopeCustomer->ekind : '',
                'salesman'          => $hopeCustomer ? $hopeCustomer->person : '',
                'salesman_display'  => $salesmanDisplay,
                'customer_rank'     => $hopeCustomer ? $hopeCustomer->customer_rank : '',
                'customer_name'     => $hopeCustomer ? $hopeCustomer->company : '',
                'case_name'         => $hopeCustomer ? $hopeCustomer->case_name : '',
                'predeal_date'      => $predealDate,
                'loss_date'         => date('Y-m-d'), // 今天日期
                'loss_reason'       => '',
                'note'              => '',
                'city'              => $hopeCustomer ? $hopeCustomer->city : '',
                'region'            => $hopeCustomer ? $hopeCustomer->region : '',
                'address'           => $hopeCustomer ? $hopeCustomer->address : '',
                'price_lowest'      => $hopeCustomer ? $hopeCustomer->price_lowest : 0,
                'total_units'       => $totalUnits,
            ],
            //下拉選項
            'options' => [
                'loss_reasons' => HopeCustomerLoss::getLossReasonOptions(),
            ],
        ]);
    }

    //取得表單資料
    protected function get_form_data($contractno)
    {
        $hopeCustomer = PricereviewMain::with('pricereviewItemsGroupA')
            ->where('contractno', $contractno)
            ->notDeleted()
            ->first();
        
        // 計算總台數
        $totalUnits = 0;
        if ($hopeCustomer && $hopeCustomer->pricereviewItemsGroupA) {
            $totalUnits = $hopeCustomer->pricereviewItemsGroupA->sum('item_qty');
        }
        
        return [
            'hopeCustomer' => $hopeCustomer,
            'totalUnits'   => $totalUnits,
        ];
    }

    //建立
    public function store(Request $request)
    {
        return $this->storeApprovalForm($request, [
            // 建立主表
            'createModel' => function($request) {
                $user = Auth::user();
                
                // 取得有望客戶資料
                $hopeCustomer = PricereviewMain::with('pricereviewItemsGroupA')
                    ->where('contractno', $request->contractno)
                    ->notDeleted()
                    ->first();
                
                if (!$hopeCustomer) {
                    throw new \Exception('找不到有望客戶資料');
                }
                
                // 計算總台數
                $totalUnits = 0;
                if ($hopeCustomer->pricereviewItemsGroupA) {
                    $totalUnits = $hopeCustomer->pricereviewItemsGroupA->sum('item_qty');
                }
                
                // 取得營業員並保存到資料庫
                // 如果有找到對應的User，則存account_id；否則存hopeCustomer->person
                $salesman = '';
                $salesmanUser = null;
                if ($hopeCustomer && $hopeCustomer->person) {
                    $salesmanUser = User::where('account_id', $hopeCustomer->person)->first();
                    $salesman = $salesmanUser ? $salesmanUser->account_id : $hopeCustomer->person;
                }
      
               
                    // 如果有望客戶沒有區域，嘗試從營業員User取得
                    if ($salesmanUser && $salesmanUser->area_no) {
                         $area_no = $salesmanUser->area_no;
                     
                    } else {                 
                        // 取得區域
                        $area = $hopeCustomer->area ?? '';
                        $area_no = Area::noShort($area);
                
                    }
                
                
                $model = HopeCustomerLoss::create([
                    'contractno'     => $request->contractno,
                    'ekind'          => $hopeCustomer->ekind ?? '',
                    'salesman'       => $salesman,
                    'customer_rank'  => $hopeCustomer->customer_rank,
                    'customer_name'  => $request->customer_name,
                    'case_name'      => $request->case_name,
                    'predeal_date'   => $request->predeal_date,
                    'loss_date'      => now()->format('Y-m-d'),
                    'loss_reason'    => $request->loss_reason,
                    'note'           => $request->note,
                    'area_no'        => $area_no,
                    'city'           => $request->city,
                    'region'         => $request->region,
                    'address'        => $request->address,
                    'price_lowest'   => $request->price_lowest ?? 0,
                    'total_units'    => $totalUnits,
                    'approval_status' => HopeCustomerLoss::APPROVAL_STATUS_PENDING,
                    'created_by'     => $user->account_id,
                    'updated_by'     => $user->account_id,
                    'created_at'     => now(),
                ]);
                
                return $model;
            },
            // 自訂主旨
            'subject' => function($model, $request) {
                return self::FLOW_TITLE . "：" . $request->contractno . " " . $request->customer_name;
            },
        ]);
    }

    //更新
    public function update(Request $formData, $uuid)
    {
        return $this->updateApprovalForm($formData, $uuid, [
            // 更新主表（簽核過程中不允許修改表單內容）
            'updateModel' => function($model, $request) {
                  //智能更新主表
                  $this->smartUpdate($model, $request, [
                    'loss_reason',
                    'note',

                ]);
            },
            // 流程處理後的回調（無論核准或駁回都會執行）
            'afterProcess' => function($model, $request, $result) {
                // $result 是 ApprovalRequest 物件
                $approvalRequest = $result;
                
                \Log::info('流程處理完成', [
                    'loss_report_id'  => $model->id,
                    'contractno'      => $model->contractno,
                    'approval_status' => $approvalRequest->status,
                    'approval_action' => $request->input('approvalAction'),
                ]);
                
       
                // if ($approvalRequest->status == 2) {
                //     // 更新流失報告的審核狀態
                //     $model->update([
                //         'approval_status'     => HopeCustomerLoss::APPROVAL_STATUS_APPROVED,
                //         'final_approval_date' => now()
                //     ]);

                   
                // }
      
                // elseif ($approvalRequest->status == 3) {
                //     // 更新流失報告的審核狀態
                //     $model->update([
                //         'approval_status' => HopeCustomerLoss::APPROVAL_STATUS_REJECTED,
                //             'final_approval_date' => now()
                //     ]);
                    
                //     \Log::info('流失報告已駁回', [
                //         'loss_report_id' => $model->id,
                //         'contractno'     => $model->contractno,
                //     ]);
                // }
            },
        ]);
    }


}
