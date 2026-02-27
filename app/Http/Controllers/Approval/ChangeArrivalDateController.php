<?php
/*
    批次更改預計出貨日
    @author Zeke
    @date 2025-12-03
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
use App\Models\ChangeArrivalDate;
use App\Models\ChangeArrivalDateDetail;
use App\Models\WipwholestatusChanges;
use App\Models\WMS\Wipwholestatus;

class ChangeArrivalDateController extends FlowController implements HasMiddleware
{
    const FLOW_SLUG   = 'ChangeArrivalDate';
    const FLOW_HEIGHT = '80px';
    const FLOW_SCROLL = false;
    const FLOW_TITLE  = '批次更改預計出貨日';
    const FLOW_VIEW   = 'pages.approval.change_arrival_date.index';
    const FLOW_JS     = 'approval/change_arrival_date';

    //權限
    public static function middleware(): array
    {
        return [
            //new Middleware('permission:menu.6003.view',    only: ['index']),
            //new Middleware('permission:menu.6003.create',  only: ['create', 'store']),
            //new Middleware('permission:menu.6003.edit',    only: ['edit', 'update']),
            //new Middleware('permission:menu.6003.delete',  only: ['destroy']),
        ];
    }

    //顯示
    public function show($id)
    {
        $model = ChangeArrivalDate::with(['details', 'sales', 'warehouse', 'approvalRequest.currentUsers.user'])->where('id', $id)->firstOrFail();
        $custom = Wipwholestatus::where('contractno', $model->contract_no)->value('custom');
        extract( $this->get_form_data($model->contract_no));
        return $this->showApprovalForm($model, [
            'mainData' => [
                'contract_no'       => $model->contract_no,
                'custom'            => $custom,
                'sales_name'        => $model->sales->name . '(' . $model->sales->account_id . ')',
                'warehouse_name'    => $model->warehouse->name . '(' . $model->warehouse->account_id . ')',
                'change_type'       => $model->change_type,
                'change_reason'     => $model->change_reason,
            ],
            //下拉選項
            'options'       => [
                'sales'     => $sales,
                'warehouse' => $warehouse,
            ],
            'detailItems'   => $model->details,
        ]);
    }

    //新增
    public function create(Request $request)
    {
        $contract_no = $request->input('contractno', '');
        extract( $this->get_form_data($contract_no));
        return $this->createApprovalForm([
            //主資料
            'mainData' => [
                'contract_no'   => $contract_no,
                'custom'        => $wips->first()?->custom ?? '',
            ],
            //下拉選項
            'options' => [
                'sales'     => $sales,
                'warehouse' => $warehouse,
            ],
            //明細資料
            'detailItems'   => $wips,
        ]);
    }

    //取得表單資料
    protected function get_form_data($contract_no){
        $wips = Wipwholestatus::select(
                'id as wip_id', 
                'facilityno as facility_no',
                'salesid',
                'warehouseid',
                'custom',
                'real_contract_arrival_date as original_date',
                DB::raw('NULL as changed_date'),
                )
            ->where('contractno', $contract_no)
            ->where('status', 1)
            ->orderBy('facilityno')
            ->get();
        $sales = User::getNameWithAccountByIds($wips->pluck('salesid'));
        $warehouse = User::getNameWithAccountByIds($wips->pluck('warehouseid'));
        return [
            'wips'      => $wips,
            'sales'     => $sales,
            'warehouse' => $warehouse,
        ];
    }

    //建立
    public function store(Request $request)
    {
        return $this->storeApprovalForm($request, [
            // 建立主表與明細
            'createModel' => function($request) {
                $model = ChangeArrivalDate::create([
                    'contract_no'   => $request->contract_no,
                    'sales_id'      => $request->sales_id,
                    'warehouse_id'  => $request->warehouse_id,
                    'change_type'   => $request->change_type,
                    'change_reason' => $request->change_reason,
                    'created_by'    => Auth::id(),
                    'created_at'    => now(),
                ]);

                // 寫入明細
                foreach ($request->detail as $item) {
                    // 只有當 changed_date 有填寫時才寫入
                    if (!empty($item['changed_date'])) {
                        ChangeArrivalDateDetail::create([
                            'parent_id'     => $model->id,
                            'wip_id'        => $item['wip_id'],
                            'facility_no'   => $item['facility_no'],
                            'original_date' => $item['original_date'],
                            'changed_date'  => $item['changed_date'],
                        ]);
                    }
                }
                return $model;
            },
            // 自訂主旨
            'subject' => function($model, $request) {
                return self::FLOW_TITLE . "：" . $request->contract_no . " " . $request->custom;
            },
        ]);
    }

    //更新
    public function update(Request $formData, $uuid)
    {
        return $this->updateApprovalForm($formData, $uuid, [
            // 更新主表與明細
            'updateModel' => function($model, $request) {
                //智能更新主表
                $this->smartUpdate($model, $request, [
                    'sales_id', 
                    'warehouse_id', 
                    'change_type',
                    'change_reason'
                ]);
                // 更新明細
                /* ChangeArrivalDateDetail::where('parent_id', $model->id)->delete();
                foreach ($request->detail as $item) {
                    if (!empty($item['changed_date'])) {
                        ChangeArrivalDateDetail::create([
                            'parent_id'     => $model->id,
                            'wip_id'        => $item['wip_id'],
                            'facility_no'   => $item['facility_no'],
                            'original_date' => $item['original_date'],
                            'changed_date'  => $item['changed_date'],
                        ]);
                    }
                } */
            },
        ]);
    }

    //更改預計出貨日(API)
    public function updateDate($id, Request $request)
    {
        try {
            DB::beginTransaction();
            $model = ChangeArrivalDate::with('details')->where('id', $id)->firstOrFail();
            foreach ($model->details as $detail) {
                if (!empty($detail->changed_date)) {
                    //更新 wipwholestatus 預計出貨日
                    Wipwholestatus::where('id', $detail->wip_id)
                        ->update(['real_contract_arrival_date' => $detail->changed_date]);
                    //記錄變更歷史
                    $wip = Wipwholestatus::find($detail->wip_id);
                    $now = now();
                    WipwholestatusChanges::create([
                        'wip_id' => $id,
                        'contract_no' => $wip->contractno,
                        'facility_no' => $wip->facilityno,
                        'field_name' => 'real_contract_arrival_date',
                        'old_value' => $detail->original_date,
                        'new_value' => $detail->changed_date,
                        'reason' => '批次更改預計出貨日',
                        'applicant_id' => auth()->id(),
                        'applied_at' => $now,
                        'approver_id' => null,
                        'approved_at' => $now, //自動通過
                        'status' => 1,
                        'change_type' => 2,
                    ]);
                }
            }
            DB::commit();
            return response()->json(['success' => true, 'message' => '預計出貨日更新成功']);
        } catch (\Exception $e) {
            DB::rollBack();
            return error_response($e);
        }   
    }

}
