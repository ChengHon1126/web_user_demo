<?php
/*
    簽核範本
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
use Illuminate\Support\Facades\Http;
use App\Actions\Common\File;
use App\Enums\Area;
use App\Models\User;
use App\Models\ApprovalRequest;
use App\Models\OutsourcingContract;
use App\Models\OutsourcingContractVoid;
use App\Models\WMS\Wipwholestatus;


class OutsourcingContractVoidController extends FlowController implements HasMiddleware
{
    const FLOW_SLUG   = 'OutsourcingContractVoid';
    const FLOW_HEIGHT = '140px';
    const FLOW_SCROLL = false;
    const FLOW_TITLE  = '外包承攬合約作廢申請單';
    const FLOW_VIEW   = 'pages.approval.outsourcing_contract_void.index';
    const FLOW_JS     = 'approval/outsourcing_contract_void';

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
        $model = OutsourcingContractVoid::where('id', $id)->firstOrFail();
        extract($this->get_form_data($model->org_id));
        $old = OutsourcingContract::where('id', $model->org_id)->first();
        return $this->showApprovalForm($model, [
            'mainData' => [
                'void_type'        => $model->void_type,
                'void_reason'      => $model->void_reason,
                'accounting_id'    => $model->accounting_id,
                'is_discount'      => $model->is_discount,
                'discount_number'  => $model->discount_number,
                'uuid'             => $old->approvalRequest->uuid ?? null,
            ],
            'options' => [
                'accounting' => $accounting,
            ],
        ]);
    }

    //新增
    public function create(Request $request)
    {
        $id = $request->input('id');
        extract($this->get_form_data($id));
        $org_is_void = OutsourcingContract::where('id', $id)
            ->where('is_void', 1)
            ->exists();
        return $this->createApprovalForm([
            //主資料
            'mainData' => [
                'org_id'        => $id,
                'uuid'          => $approvalRequest->uuid,
                'org_is_void'   => $org_is_void,
            ],
        ],[
            'havePermit' => !$org_is_void,
        ]);
    }

    //取得表單資料
    protected function get_form_data($id)
    {
        $outsourcingContract = OutsourcingContract::where('id', $id)->firstOrFail();
        $approvalRequest = $outsourcingContract->approvalRequest;
        $accounting = User::getByDepartment('會計暨主計處');
        return [
            'approvalRequest'   => $approvalRequest,
            'accounting'        => $accounting,
        ];
    }

    //建立
    public function store(Request $request)
    {
        return $this->storeApprovalForm($request, [
            // 建立主表與明細
            'createModel' => function ($request) {
                $model = OutsourcingContractVoid::create([
                    'org_id'                    => $request->org_id,
                    'void_type'                 => $request->void_type,
                    'void_reason'               => $request->void_reason,
                    'created_by'                => Auth::id(),
                    'created_at'                => now(),
                ]);
                return $model;
            },
            // 自訂主旨
            'subject' => function ($model, $request) {
                $org = OutsourcingContract::where('id', $model->org_id)->first();
                return self::FLOW_TITLE . "：" . $org->contract_no . " " . $org->custom;
            },
        ]);
    }

    //更新
    public function update(Request $formData, $uuid)
    {
        return $this->updateApprovalForm($formData, $uuid, [
            'updateModel' => function ($model, $request) {
                $this->smartUpdate($model, $request, [
                    'void_type',
                    'void_reason',
                    'accounting_id',
                    'is_discount',
                    'discount_number',
                ]);
            },
            'onStep' => [
                'END' => function($model, $formData, $request) {
                    $this->voidOutsourcingContract($model->org_id);
                },
            ],
        ]);
    }
    
    //作廢原合約
    public function voidOutsourcingContract($org_id)
    {
        try {
            DB::beginTransaction();
            $org = OutsourcingContract::where('id', $org_id)->firstOrFail();
            $org->is_void = 1; //作廢
            $org->save();
            DB::commit();
            return response()->json(['success' => true, 'message' => '外包承攬合約作廢成功']);
        } catch (\Exception $e) {
            DB::rollBack();
            return error_response($e);
        }
    }
}
