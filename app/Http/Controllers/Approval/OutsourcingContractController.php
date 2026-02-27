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
use App\Http\Resources\FileResource;


class OutsourcingContractController extends FlowController implements HasMiddleware
{
    const FLOW_SLUG   = 'OutsourcingContract';
    const FLOW_HEIGHT = '220px';
    const FLOW_SCROLL = false;
    const FLOW_TITLE  = '外包承攬合約';
    const FLOW_VIEW   = 'pages.approval.outsourcing_contract.index';
    const FLOW_JS     = 'approval/outsourcing_contract';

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
        $model = OutsourcingContract::with(['details', 'dept', 'attachments'])->where('id', $id)->firstOrFail();
        extract($this->get_form_data($model->contract_no));
        $details = $model->details->map(function ($detail) {
            $detail->over_cost = $detail->over_cost == 1 ? '是' : '否';
            return $detail;
        });
        //是否變更發包單價
        if($model->is_change){
            $old = OutsourcingContract::with('details')->where('id', $model->org_id)->first();
            $oldDetails = $old->details->map(function ($d) {
                return $d->wip_id . '-' . $d->price_without_tax;
            })->toArray();

            $price_change = 0;
            foreach ($model->details as $detail) {
                $key = $detail->wip_id . '-' . $detail->price_without_tax;
                if (!in_array($key, $oldDetails)) {
                    $price_change = 1;
                    break;
                }
            }
            //$price_change = $old->total_with_tax != $model->total_with_tax ? 1 : 0;
            session(['condition_data' => [
                'price_change' => $price_change,
            ]]);
        }
        return $this->showApprovalForm($model, [
            'title' => $model->is_change ? '外包承攬合約變更申請' : self::FLOW_TITLE,
            'mainData' => [
                'id'                        => $model->id,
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
                'is_void'                   => $model->is_void,
                'attachments'               => FileResource::collection($model->attachments),
                'is_change'                 => $model->is_change,
                'change_type'               => $model->is_change ? $model->change_type : null,
                'change_reason'             => $model->is_change ? $model->change_reason : null,
                'org_id'                    => $model->is_change ? $model->org_id : null,
                'uuid'                      => $model->is_change ? $old->approvalRequest->uuid ?? null : null,
                'accounting_id'             => $model->is_change ? $model->accounting_id : null,
                'price_change'              => $model->is_change ? $price_change : null,
                'is_discount'               => $model->is_change ? $model->is_discount : null,
                'discount_number'           => $model->is_change ? $model->discount_number : null,
            ],
            //下拉選項
            'options' => [
                'partners'   => $partners,
                'accounting' => $accounting,
            ],
            'others' => [
                'contracts'     => $contracts,
                'existContracts' => $existContracts,
                'wipData'=> $wips->mapWithKeys(fn($item) => [$item->wip_id => $item]),
            ],
            'detailItems'   => $model->details,
            'canviewCost'   => $canviewCost,
        ],[
            'height'   => $model->is_change ? '300px' : self::FLOW_HEIGHT,
        ]);
    }

    //新增
    public function create(Request $request)
    {
        $contract_no = $request->input('contractno');
        $id = $request->input('id');

        if($id){
            $isChange = true;
            $title = '外包承攬合約變更申請';
            $slug = 'OutsourcingContractChange';
            $height = '300px';
            extract($this->get_form_data($id, true));
        }else{
            $isChange = false;
            $title = self::FLOW_TITLE;
            $slug = self::FLOW_SLUG;
            $height = self::FLOW_HEIGHT;
            extract($this->get_form_data($contract_no));
        }
        //extract($this->get_form_data($contract_no));
        $area_no = $wips->first()?->area_no ?? '';
        session(['area_no' => $area_no]);
        session(['condition_data' => [
            'is_change' => $isChange,
        ]]);
        return $this->createApprovalForm([
            'title' => $title,
            //主資料
            'mainData' => [
                'is_change'             => $isChange? 1 : 0,
                'org_id'                => $id ?? null,
                'contract_no'           => $contract_no,
                'custom'                => $wips->first()?->custom ?? '',
                'address'               => $wips->first()?->address ?? '',
                'area_no'               => $area_no,
                'area_no_name'          => Area::txtShort($area_no),
                'contract_type'         => $wips->first()?->contract_type ?? '',
                'contract_type_name'    => ($wips->first()?->contract_type ?? '') == 'A' ? '新梯' : '汰改',
                'total_over_price'      => 1,
                'total_over_cost'       => 0,
                'priceLink'             => $priceLink,
                'uuid'                  => $approvalRequest->uuid ?? null, 
                'is_void'               => 0,
            ],
            //下拉選項
            'options' => [
                'partners'  => $partners,
                'accounting' => $accounting,
            ],
            'others' => [
                'contracts'     => $contracts,
                'existContracts' => $existContracts,
            ],
            //明細資料
            'detailItems'   => $wips,
            'canviewCost'   => $canviewCost,
        ],[
            'flowSlug' => $slug,
            'height'   => $height,
        ]);
    }

    //取得表單資料
    protected function get_form_data($contract_no, $isId = false)
    {
        $id = null;
        //變更合約
        if($isId){
            $id = $contract_no;
            $outsourcingContract = OutsourcingContract::where('id', $id)->firstOrFail();
            $contract_no = $outsourcingContract->contract_no;
            $approvalRequest = $outsourcingContract->approvalRequest;
        }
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
            ->where('outsourcing_contract.is_void', 0)
            ->whereIn('outsourcing_contract.approval_status', [2, 3]) //只取已核准或執行中的
            ->when($isId, function ($query) use ($id) {//變更合約
                return $query->where('outsourcing_contract.id', '!=', $id);//排除原合約
            })
            ->get()
            ->map(function ($item) {
                return $item->wip_id . '_' . $item->type; // 組合成唯一鍵
            })
            ->toArray();
        //ddd($contracts);
        $existContracts = OutsourcingContract::where('contract_no', $contract_no)
            ->where('outsourcing_contract.is_void', 0)
            ->whereIn('approval_status', [2, 3]) //只取已核准或執行中的
            ->get()
            ->pluck('outsourcing_contract_no')
            ->toArray();
        //ddd($existContracts);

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

        $accounting = User::getByDepartment('會計暨主計處');
        return [
            'wips'              => $wips,
            'contract_no'       => $contract_no,
            'contracts'         => $contracts, //[],
            'existContracts'    => $existContracts,
            'partners'          => $partnerList->toArray(),
            'priceLink'         => $priceReviewMainId ? OldWms::get_link_iframe('mkt/pricereviewCheck.php') . '&id=' . $priceReviewMainId : null,
            'canviewCost'       => $canviewCost,
            'approvalRequest'   => $approvalRequest??null,
            'accounting'        => $accounting,
        ];
    }

    //建立
    public function store(Request $request)
    {
        //ddd($request->all());
        // 驗證合約號是否重複
        $existingContract = OutsourcingContract::where('outsourcing_contract_no', $request->outsourcing_contract_no)
            //->whereIn('approval_status', [1, 2, 3]) // 排除已駁回(4)和作廢(5)
            ->where('approval_status', '!=', 4) //排除已駁回
            ->where('approval_status', '!=', 5) //排除作廢的
            //->whereIn('approval_status', [2, 3]) //只取已核准或執行中的
            ->first();
        
        if ($existingContract) {
            return response()->json([
                'success' => false,
                'message' => "合約號 {$request->outsourcing_contract_no} 已存在,請重新產生",
            ], 422);
        }
        return $this->storeApprovalForm($request, [
            // 建立主表與明細
            'createModel' => function ($request) {
                $model = OutsourcingContract::create([
                    'is_change'                 => $request->is_change ? 1 : 0,
                    'org_id'                    => $request->org_id ?? null,
                    'change_type'               => $request->change_type ?? null,
                    'change_reason'             => $request->change_reason ?? null,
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
                $title = $request->is_change ? '外包承攬合約變更申請' : self::FLOW_TITLE;
                return $title . "：" . $request->outsourcing_contract_no . " " . $request->custom;
            },
            'flowSlug' => $request->is_change ? 'OutsourcingContractChange' : self::FLOW_SLUG,
        ]);
    }

    //更新
    public function update(Request $formData, $uuid)
    {
        //ddd($formData->all());
        return $this->updateApprovalForm($formData, $uuid, [
            // 更新主表與明細
            'updateModel' => function ($model, $formData) {
                //ddd($request->all());
                //智能更新主表
                $this->smartUpdate($model, $formData, [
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
                    'accounting_id',
                    'is_discount',
                    'discount_number',
                    'change_reason',
                    'change_type',
                ]);
                // 更新明細
                if ($formData->has('detail')) {
                    OutsourcingContractDetail::where('parent_id', $model->id)->delete();
                    foreach ($formData->detail as $item) {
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
                if ($formData->filled('attachments')) {
                    File::syncFiles($model, $formData->attachments, 'outsourcing_contract', 'attachments');
                }
            },
            'onStep' => [
                'END' => function($model, $formData, $request) {
                    if($model->is_change){
                        $this->voidOutsourcingContract($model->id);
                    }
                    $this->updateWip($model->id);
                },
            ],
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
                $mi = $data['mi'] ?? null;
                $isNumeric = is_numeric($mi) && $mi >= 0;
            
                return response()->json([
                    'success' => true,
                    'over_cost' => $isNumeric ? (float)$mi : -1,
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

    //外包廠商,發包日回填大日程
    public function updateWip($id)
    {
        try {
            DB::beginTransaction();
            $model = OutsourcingContract::with('details')->where('id', $id)->firstOrFail();
            foreach ($model->details as $detail) {                
                $wip = Wipwholestatus::find($detail->wip_id);
                $now = now();
                $date = date('Y-m-d');
                //更新 wipwholestatus 外包廠商
                if($detail->type == '安裝'){
                    Wipwholestatus::where('id', $detail->wip_id)
                        ->update([
                            'install_outsourcer' => $model->BizPartnerName,
                            'install_outsourcer_date' => $date,
                        ]);
                    WipwholestatusChanges::create([
                        'wip_id' => $wip->id,
                        'contract_no' => $wip->contractno,
                        'facility_no' => $wip->facilityno,
                        'field_name' => 'install_outsourcer',
                        'old_value' => $wip->install_outsourcer,
                        'new_value' => $model->BizPartnerName,
                        'reason' => '外包承攬合約回填大日程',
                        'applicant_id' => auth()->id(),
                        'applied_at' => $now,
                        'approver_id' => null,
                        'approved_at' => $now, //自動通過
                        'status' => 1,
                        'change_type' => 2,
                    ]);
                    WipwholestatusChanges::create([
                        'wip_id' => $wip->id,
                        'contract_no' => $wip->contractno,
                        'facility_no' => $wip->facilityno,
                        'field_name' => 'install_outsourcer_date',
                        'old_value' => $wip->install_outsourcer_date,
                        'new_value' => $date,
                        'reason' => '外包承攬合約回填大日程',
                        'applicant_id' => auth()->id(),
                        'applied_at' => $now,
                        'approver_id' => null,
                        'approved_at' => $now, //自動通過
                        'status' => 1,
                        'change_type' => 2,
                    ]);
                }elseif($detail->type == '試車'){
                    Wipwholestatus::where('id', $detail->wip_id)
                        ->update([
                            'tryrun_outsourcer' => $model->BizPartnerName,
                            'tryrun_outsourcer_date' => $date,
                        ]);
                    WipwholestatusChanges::create([
                        'wip_id' => $id,
                        'contract_no' => $wip->contractno,
                        'facility_no' => $wip->facilityno,
                        'field_name' => 'tryrun_outsourcer',
                        'old_value' => $wip->tryrun_outsourcer,
                        'new_value' => $model->BizPartnerName,
                        'reason' => '外包承攬合約回填大日程',
                        'applicant_id' => 0,
                        'applied_at' => $now,
                        'approver_id' => null,
                        'approved_at' => $now, //自動通過
                        'status' => 1,
                        'change_type' => 2,
                    ]);
                    WipwholestatusChanges::create([
                        'wip_id' => $id,
                        'contract_no' => $wip->contractno,
                        'facility_no' => $wip->facilityno,
                        'field_name' => 'tryrun_outsourcer_date',
                        'old_value' => $wip->tryrun_outsourcer_date,
                        'new_value' => $date,
                        'reason' => '外包承攬合約回填大日程',
                        'applicant_id' => 0,
                        'applied_at' => $now,
                        'approver_id' => null,
                        'approved_at' => $now, //自動通過
                        'status' => 1,
                        'change_type' => 2,
                    ]);
                }
            }
            DB::commit();
            return response()->json(['success' => true, 'message' => '外包廠商回填大日程成功']);
        } catch (\Exception $e) {
            DB::rollBack();
            return error_response($e);
        }
    }

    
    //作廢原合約
    public function voidOutsourcingContract($id)
    {
        try {
            DB::beginTransaction();
            $model = OutsourcingContract::where('id', $id)->firstOrFail();
            $org = OutsourcingContract::where('id', $model->org_id)->firstOrFail();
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
