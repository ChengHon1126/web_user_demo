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
use App\Models\ExampleForm;
use App\Models\ExampleFormDetail;
use App\Models\WMS\Wipwholestatus;


class ExampleFormController extends FlowController implements HasMiddleware
{
    const FLOW_SLUG   = 'OutsourcingContract';
    const FLOW_HEIGHT = '260px';
    const FLOW_SCROLL = false;
    const FLOW_TITLE  = '簽核範本';
    const FLOW_VIEW   = 'pages.approval.example_form.index';
    const FLOW_JS     = 'approval/example_form';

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
        $model = OutsourcingContract::with(['details', 'attachments'])->where('id', $id)->firstOrFail();
        extract($this->get_form_data($model->contract_no));
        $details = $model->details->map(function ($detail) {
            $detail->over_cost = $detail->over_cost == 1 ? '是' : '否';
            return $detail;
        });
        return $this->showApprovalForm($model, [
            'mainData' => [
                'contract_no'               => $model->contract_no,
                'custom'                    => $model->custom,
                'area_no'                   => $model->area_no,
                'area_no_name'              => Area::txtShort($model->area_no),
                'created_by'                => $model->created_by,
                'created_at'                => $model->created_at,
                'dept_id'                   => $model->dept->dept_id,
                'creator_dept_name'         => $model->dept->dept_name ?? '',
                'attachments'           => FileResource::collection($model->attachments),
            ],
            'detailItems'   => $model->details,
        ]);
    }

    //新增
    public function create(Request $request)
    {
        $contract_no = $request->input('contractno', '');
        extract($this->get_form_data($contract_no));
        $area_no = $wips->first()?->area_no ?? '';
        session(['area_no' => $area_no]);
        return $this->createApprovalForm([
            //主資料
            'mainData' => [
                'contract_no'           => $contract_no,
                'custom'                => $wips->first()?->custom ?? '',
                'address'               => $wips->first()?->address ?? '',
                'area_no'               => $area_no,
                'area_no_name'          => Area::txtShort($area_no),
            ],
            //明細資料
            'detailItems'   => $wips,
        ]);
    }

    //取得表單資料
    protected function get_form_data($contract_no)
    {
        $wips = Wipwholestatus::select(
                'wipwholestatus.id as wip_id',
                'facilityno as facility_no',
                'facility_area_no as area_no',
                'custom',
            )
            ->where('contractno', 'M220005')
            ->where('status', 1)
            ->orderBy('facilityno')
            ->get();
        return [
            'wips'       => $wips,
        ];
    }

    //建立
    public function store(Request $request)
    {
        return $this->storeApprovalForm($request, [
            // 建立主表與明細
            'createModel' => function ($request) {
                $model = OutsourcingContract::create([
                    'contract_no'               => $request->contract_no,
                    'custom'                    => $request->custom,
                    'created_by'                => Auth::id(),
                    'created_at'                => now(),
                ]);

                // 寫入明細
                foreach ($request->detail as $item) {
                    OutsourcingContractDetail::create([
                        'parent_id'             => $model->id,
                        'wip_id'                => $item['wip_id'],
                        'facility_no'           => $item['facility_no'],
                    ]);
                }

                //寫入附件
                if ($request->filled('attachments')) {
                    File::syncFiles($model, $request->attachments, 'outsourcing_contract', 'attachments');
                }

                return $model;
            },
            // 自訂主旨
            'subject' => function ($model, $request) {
                return self::FLOW_TITLE . "：" . $model->contract_no . " " . $model->custom;
            },
        ]);
    }

    //更新
    public function update(Request $formData, $uuid)
    {
        return $this->updateApprovalForm($formData, $uuid, [
            // 更新主表與明細
            'updateModel' => function ($model, $request) {
                //ddd($request->all());
                //智能更新主表
                $this->smartUpdate($model, $request, [
                    'outsourcing_contract_no',
                    'total_cost',
                    'total_without_tax',
                    'total_with_tax',
                    'address',
                    'total_over_price',
                    'total_over_cost',
                    'remark',
                    'BizPartnerId',
                    'BizPartnerName',
                    'LinkMan',
                    'WorkTelNo',
                    'ContactAddress',
                ]);
                // 更新明細
                if ($request->has('detail')) {
                    OutsourcingContractDetail::where('parent_id', $model->id)->delete();
                    foreach ($request->detail as $item) {
                        OutsourcingContractDetail::create([
                            'parent_id'             => $model->id,
                            'wip_id'                => $item['wip_id'],
                            'facility_no'           => $item['facility_no'],
                            'spec'                  => $item['spec'],
                            'renovate_name'         => $item['renovate_name'],
                            'type'                  => $item['type'],
                            'price_without_tax'     => $item['price_without_tax'],
                            'price_with_tax'        => $item['price_with_tax'],
                            'cost_limit'            => $item['cost_limit'],
                            'over_cost'             => $item['over_cost'] == '是' ? 1 : 0,
                            'first_payment'         => $item['first_payment'],
                            'first_payment_amount'  => $item['first_payment_amount'],
                            'second_payment'        => $item['second_payment'],
                            'second_payment_amount' => $item['second_payment_amount'],
                            'third_payment'         => $item['third_payment'],
                            'third_payment_amount'  => $item['third_payment_amount'],
                        ]);
                    }
                }
                //更新附件
                if ($request->filled('attachments')) {
                    File::syncFiles($model, $request->attachments, 'outsourcing_contract', 'attachments');
                }
            },
        ]);
    }
}
