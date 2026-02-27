<?php
/*
    外包承攬合約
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
use App\Actions\Common\Flow;
use App\Actions\Common\T8;
use App\Actions\Common\OldWms;
use App\Actions\Common\File;
use App\Enums\Area;
use App\Models\User;
use App\Models\Files;
use App\Models\ApprovalRequest;
use App\Models\OutsourcingContract;
use App\Models\OutsourcingContractDetail;
use App\Models\WipwholestatusChanges;
use App\Models\WMS\Wipwholestatus;
use App\Models\WMS\PricereviewMain;
use App\Http\Controllers\FileUploadController;
use App\Models\PhoneLossReplacement;
use App\Models\PhoneLossReplacementReason;

class PhoneLossReplacementController extends FlowController implements HasMiddleware
{
    const MENU_CODE = 'menu.1009.';
    const FLOW_SLUG   = 'PhoneLossReplacement';
    const FLOW_HEIGHT = '80px';
    const FLOW_SCROLL = false;
    const FLOW_TITLE  = '手機遺失補辦報告';
    const FLOW_VIEW   = 'pages.approval.phone_loss_replacement.index';
    const FLOW_JS     = 'approval/phone_loss_replacement';

    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:' . self::MENU_CODE . 'view',    only: ['index']),

        ];
    }

    //顯示
    public function show($id)
    {
        $model = PhoneLossReplacement::with(['details', 'dept', 'attachments'])->where('id', $id)->firstOrFail();
        //ddd($model->attachments);
        extract($this->get_form_data($model->contract_no));
        $details = $model->details->map(function ($detail) {
            $detail->over_cost = $detail->over_cost == 1 ? '是' : '否';
            return $detail;
        });
        return $this->showApprovalForm($model, [
            'mainData' => [
                'contract_no'               => $model->contract_no,
                'outsourcing_contract_no'   => $model->outsourcing_contract_no,
                'custom'                    => $model->custom,
                'total_cost'                => $model->total_cost,
                'total_without_tax'         => $model->total_without_tax,
                'total_with_tax'            => $model->total_with_tax,
                'area_no'                   => $model->area_no,
                'area_no_name'              => Area::txtShort($model->area_no),
                'contract_type_name'        => $model->contract_type_name,
                'address'                   => $model->address,
                'total_over_price'          => $model->total_over_price,
                'total_over_cost'           => $model->total_over_cost,
                'remark'                    => $model->remark,
                'BizPartnerId'              => $model->BizPartnerId,
                'BizPartnerName'            => $model->BizPartnerName,
                'LinkMan'                   => $model->LinkMan,
                'WorkTelNo'                 => $model->WorkTelNo,
                'ContactAddress'            => $model->ContactAddress,
                //'price_review_id'           => $model->price_review_id,
                'created_by'                => $model->created_by,
                'created_at'                => $model->created_at,
                'dept_id'                   => $model->dept->dept_id,
                'creator_dept_name'         => $model->dept->dept_name ?? '',
                'priceLink'                 => $priceLink,
                'attachments'               => $model->attachments->map(function ($file) {
                    return [
                        'id' => $file->id,
                        'name' => $file->filename,
                        'url' => $file->url(),
                        'type' => $file->type(),
                        'size' => $file->size,
                        'size_formatted' => $this->formatBytes($file->size),
                    ];
                }),
            ],
            //下拉選項
            'options' => [
                'partners'  => $partners,
            ],
            'others' => [
                'contracts'     => $contracts,
            ],
            'detailItems'   => $model->details,
            'canviewCost'   => $canviewCost,
        ]);
    }

    //新增
    public function create(Request $request)
    {
        // $contract_no = $request->input('contractno', '');
        // extract($this->get_form_data());
        // $area_no = $wips->first()?->area_no ?? '';
        // session(['area_no' => $area_no]);
        return $this->createApprovalForm([
            //主資料
            'mainData' => [],
            // //下拉選項
            // 'options' => [
            //     'partners'  => $partners,
            // ],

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
            DB::raw('IF(real_address = "" OR wipwholestatus.real_address IS NULL, wipwholestatus.address, wipwholestatus.real_address) as address'),
            'contract_type',
            DB::raw("
                    CASE
                        WHEN ex.is_free = 1 THEN 'M1F'
                        WHEN ex.M1H = 1 THEN 'M1H'
                        ELSE h.renovate_name
                    END as renovate_name
                "), //汰改種類
            DB::raw('CONCAT(facility_kind,"-", numberofpassenger,"-", weight,"-", numberofstop,"/", numberoffloor,"-", opentype, speed) as spec'), //規格
            DB::raw('NULL as first_payment'),
        )
            ->leftJoin('wipwholestatus_extra as ex', 'ex.wip_id', '=', 'wipwholestatus.id')
            ->leftJoin('renovate_type as h', 'h.renovate_type', '=', 'wipwholestatus.renovate_type')
            ->where('contractno', $contract_no)
            ->where('status', 1)
            ->orderBy('facilityno')
            ->get();
        $partnerList = T8::getSupplierList();
        $partners = $partnerList->toArray();

        //取得已發包：wip_id + type
        $contracts = OutsourcingContractDetail::select('wip_id', 'type')
            ->join('outsourcing_contract', 'outsourcing_contract_details.parent_id', '=', 'outsourcing_contract.id')
            ->whereIn('wip_id', $wips->pluck('wip_id'))
            //->where('outsourcing_contract.status', 1)
            ->where('outsourcing_contract.status', '!=', 4) //排除已駁回
            ->where('outsourcing_contract.status', '!=', 5) //排除作廢的
            ->get()
            ->map(function ($item) {
                return $item->wip_id . '_' . $item->type; // 組合成唯一鍵
            })
            ->toArray();

        $priceReviewMainId = PricereviewMain::where('contractno', $contract_no)
            ->where('status', 'YY')
            ->orderByDesc('id')
            ->value('id');

        //是否可看見成本
        $user = auth()->user();
        $canviewCost =  $user->hasRole('超級管理員') ||
            $user->hasRole('🧊工事部-總部經理') ||
            $user->hasRole('營銷總處-副總') ||
            $user->hasRole('採購發包總處-副總') ||
            $user->hasRole('總經理') ||
            $user->isAccounting();
        //ddd($priceReviewMainId);
        //ddd(OldWms::get_link_iframe('mkt/pricereviewCheck.php').'&id='.$priceReviewMainId);
        return [
            'wips'       => $wips,
            'contracts'  => $contracts, //[],
            'partners'   => $partnerList->toArray(),
            'priceLink'  => $priceReviewMainId ? OldWms::get_link_iframe('mkt/pricereviewCheck.php') . '&id=' . $priceReviewMainId : null,
            'canviewCost' => $canviewCost,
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
                    'outsourcing_contract_no'   => $request->outsourcing_contract_no,
                    'custom'                    => $request->custom,
                    'total_cost'                => $request->total_cost,
                    'total_without_tax'         => $request->total_without_tax,
                    'total_with_tax'            => $request->total_with_tax,
                    'area_no'                   => $request->area_no,
                    'contract_type_name'        => $request->contract_type_name,
                    'address'                   => $request->address,
                    'total_over_price'          => $request->total_over_price,
                    'total_over_cost'           => $request->total_over_cost,
                    'remark'                    => $request->remark,
                    'BizPartnerId'              => $request->BizPartnerId,
                    'BizPartnerName'            => $request->BizPartnerName,
                    'LinkMan'                   => $request->LinkMan,
                    'WorkTelNo'                 => $request->WorkTelNo,
                    'ContactAddress'            => $request->ContactAddress,
                    'dept_id'                   => $request->dept_id,
                    'created_by'                => Auth::id(),
                    'created_at'                => now(),
                ]);

                // 寫入明細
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

                //寫入附件
                if ($request->filled('attachments')) {
                    File::syncFiles($model, $request->attachments, 'outsourcing_contract', 'attachments');
                }

                return $model;
            },
            // 自訂主旨
            'subject' => function ($model, $request) {
                return self::FLOW_TITLE . "：" . $request->outsourcing_contract_no . " " . $request->custom;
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

    //取得外包成本上限
    public function getCostLimit(Request $request)
    {
        try {
            $response = Http::timeout(10)
                ->get('https://api.masada.com.tw/api/return_outsource_mi', [
                    'wip_id' => $request->wip_id,
                    'type' => $request->type,
                ]);

            if ($response->successful()) {
                $data = $response->json();
                return response()->json([
                    'success' => true,
                    'over_cost' => (isset($data['mi']) && $data['mi'] != 0) ? $data['mi'] : -1,
                    //'over_cost' => $data['mi'] ?? -1,  // 使用 mi 欄位
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'API 回應失敗',
            ], 500);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => '無法取得成本資料',
            ], 500);
        }
    }


    //發包廠商,發包日回填大日程
    public function updateData($id, Request $request)
    {
        try {
            DB::beginTransaction();
            $model = OutsourcingContract::with('details')->where('id', $id)->firstOrFail();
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
            return response()->json(['success' => true, 'message' => '發包廠商回填大日程成功']);
        } catch (\Exception $e) {
            DB::rollBack();
            return error_response($e);
        }
    }
}
