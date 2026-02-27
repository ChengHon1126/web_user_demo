<?php
/*
    贈送免保月份申請單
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
use App\Models\FreeWarrantyMonths;
use App\Models\WMS\Wipwholestatus;

class FreeWarrantyMonthsController extends FlowController implements HasMiddleware
{
    const FLOW_SLUG   = 'FreeWarrantyMonths';
    const FLOW_HEIGHT = '80px';
    const FLOW_SCROLL = false;
    const FLOW_TITLE  = '贈送免保月份申請單';
    const FLOW_VIEW   = 'pages.approval.free_warranty_months.index';
    const FLOW_JS     = 'approval/free_warranty_months';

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
        $model = FreeWarrantyMonths::where('id', $id)->firstOrFail();
        //ddd($model->toArray());
        //ddd(Area::txtShort($model->area_no ?? ''));
        //extract( $this->get_form_data($model->wip_id));
        return $this->showApprovalForm($model, [
            'mainData' => [
                'wip_id'        => $model->wip_id,
                'contract_no'   => $model->contract_no ?? '',
                'facility_no'   => $model->facility_no ?? '',
                'custom'        => $model->custom ?? '',
                'area_no'       => $model->area_no ?? '',
                'area_name'     => Area::txtShort($model->area_no ?? ''),
                'free_months'   => $model->free_months ?? '',
                'reason'        => $model->reason ?? '',
            ],
        ]);
    }

    //新增
    public function create(Request $request)
    {
        $wip_id = $request->input('wip_id');
        extract( $this->get_form_data($wip_id));
        session(['area_no' => $wip->area_no ?? '']);
        return $this->createApprovalForm([
            //主資料
            'mainData' => [
                'wip_id'        => $wip_id,
                'contract_no'   => $wip->contract_no ?? '',
                'facility_no'   => $wip->facility_no ?? '',
                'custom'        => $wip->custom ?? '',
                'area_no'       => $wip->area_no ?? '',
                'area_name'     => Area::txtShort($wip->area_no ?? ''),
            ],
        ]);
    }

    //取得表單資料
    protected function get_form_data($wip_id){
        $wips = Wipwholestatus::select(
                'id as wip_id', 
                'contractno as contract_no',
                'facilityno as facility_no',
                'area_no',
                'custom',
                )
            ->where('id', $wip_id)
            ->where('status', 1)
            ->first();
        return [
            'wip'      => $wips,
        ];
    }

    //建立
    public function store(Request $request)
    {
        //ddd($request->all());
        return $this->storeApprovalForm($request, [
            // 建立主表與明細
            'createModel' => function($request) {
                $model = FreeWarrantyMonths::create([
                    'wip_id'        => $request->wip_id,
                    'contract_no'   => $request->contract_no,
                    'facility_no'   => $request->facility_no,
                    'custom'        => $request->custom,
                    'area_no'       => $request->area_no,
                    'free_months'   => $request->free_months,
                    'reason'        => $request->reason,
                    'created_by'    => Auth::id(),
                    'created_at'    => now(),
                ]);
                return $model;
            },
            // 自訂主旨
            'subject' => function($model, $request) {
                return self::FLOW_TITLE . "：" . $request->facility_no . " " . $request->custom;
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
                    'free_months', 
                    'reason', 
                ]);
            },
        ]);
    }

    //更改免保贈送月份(API)
    public function updateData($id, Request $request)
    {
        try {
            DB::beginTransaction();
            $model = FreeWarrantyMonths::where('id', $id)->firstOrFail();
            Wipwholestatus::where('id', $model->wip_id)
                ->update(['free_warranty_months_add_month' => $model->free_months]);
           
            //記錄變更歷史
            $wip = Wipwholestatus::find($model->wip_id);
            $now = now();
            WipwholestatusChanges::create([
                'wip_id'        => $model->wip_id,
                'contract_no'   => $wip->contractno,
                'facility_no'   => $wip->facilityno,
                'field_name'    => 'free_warranty_months_add_month',
                'old_value'     => $wip->free_warranty_months_add_month,
                'new_value'     => $model->free_months,
                'reason'        => self::FLOW_TITLE,
                'applicant_id'  => 0,
                'applied_at'    => $now,
                'approver_id'   => null,
                'approved_at'   => $now, //自動通過
                'status'        => 1,
                'change_type'   => 2,
            ]);
            DB::commit();
            return response()->json(['success' => true, 'message' => '預計出貨日更新成功']);
        } catch (\Exception $e) {
            DB::rollBack();
            return error_response($e);
        }   
    }

}
