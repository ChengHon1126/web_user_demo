<?php
/*
    工勘資料上傳
    @author Zeke
    @date 2025-12-24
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
use App\Actions\Common\File;
use App\Enums\Area;
use App\Models\User;
use App\Models\ApprovalRequest;
use App\Models\SiteSurveyFile;
use App\Models\WipwholestatusChanges;
use App\Models\WMS\Wipwholestatus;
use App\Models\WMS\WipwholestatusExtra;
use App\Actions\Common\Wipwhole;
use App\Http\Resources\FileResource;

class SiteSurveyFileController extends FlowController implements HasMiddleware
{
    const FLOW_SLUG   = 'SiteSurveyFile';
    const FLOW_HEIGHT = '160px';
    const FLOW_SCROLL = false;
    const FLOW_TITLE  = '工勘資料上傳';
    const FLOW_VIEW   = 'pages.approval.site_survey_file.index';
    const FLOW_JS     = 'approval/site_survey_file';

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
        $model = SiteSurveyFile::where('id', $id)->firstOrFail();
        extract( $this->get_form_data($model->wip_id));
        //ddd($draftsman['id']==Auth::id()?'Y':'N');
        return $this->showApprovalForm($model, [
            'mainData' => [
                'wip_id'                => $model->wip_id,
                'facility_no'           => $wip->facility_no,
                'contract_no'           => $wip->contract_no,
                'contract_type'         => $wip->contract_type,
                'contract_type_name'    => $wip->contract_type_name,
                'custom'                => $wip->custom,
                'sales_id'              => $sales['id'] ?? '',
                'sales_name'            => $sales['name'] ?? '',
                'warehouse_id'          => $warehouse['id'] ?? '',
                'warehouse_name'        => $warehouse['name'] ?? '',
                'draftsman_id'          => $draftsman['id'] ?? '',
                'draftsman_name'        => $draftsman['name'] ?? '',
                'designer_id'           => $designer['id'] ?? '',
                'designer_name'         => $designer['name'] ?? '',
                'marketing_id'          => $marketing['id'] ?? '',
                'marketing_name'        => $marketing['name'] ?? '',
                'isNewMA'               => $wip->isNewMA,
                'track_length'          => $model->track_length,
                'product_info'          => $model->product_info,
                'attachments'           => FileResource::collection($model->attachments),
                'attachments2'          => FileResource::collection($model->attachments2),
            ],
            'N1_permit' => $draftsman['id']==Auth::id() /* || Auth::user()->isSuperAdmin() */, //營技改圖上傳權限
        ]);
    }

    //新增
    public function create(Request $request)
    {
        $wip_id = $request->input('wip_id');
        extract( $this->get_form_data($wip_id));
        session(['condition_data' => [
            'isNewMA' => $wip->isNewMA,
        ]]);
        $isWarehouse = $warehouse['id']==Auth::id() || Auth::user()->isSuperAdmin();//是工勘人員
        $isProduct = Wipwhole::getProductionStatus($wip_id); //是否已排產(已有排產通知日)
        $havePermit = $isWarehouse && !$isProduct;
        return $this->createApprovalForm([
            //主資料
            'mainData' => [
                'wip_id'                => $wip_id,
                'facility_no'           => $wip->facility_no,
                'contract_no'           => $wip->contract_no,
                'contract_type'         => $wip->contract_type,
                'contract_type_name'    => $wip->contract_type_name,
                'custom'                => $wip->custom,
                'sales_id'              => $sales['id'] ?? '',
                'sales_name'            => $sales['name'] ?? '',
                'warehouse_id'          => $warehouse['id'] ?? '',
                'warehouse_name'        => $warehouse['name'] ?? '',
                'draftsman_id'          => $draftsman['id'] ?? '',
                'draftsman_name'        => $draftsman['name'] ?? '',
                'designer_id'           => $designer['id'] ?? '',
                'designer_name'         => $designer['name'] ?? '',
                'marketing_id'          => $marketing['id'] ?? '',
                'marketing_name'        => $marketing['name'] ?? '',
                'isNewMA'               => $wip->isNewMA,
            ],
            'isWarehouse'   => $isWarehouse,
            'isProduct'     => $isProduct,
        ], [
            'havePermit'    => $havePermit,
        ]);
    }

    //取得表單資料
    protected function get_form_data($wip_id){
        $wip = Wipwholestatus::select(
                'wipwholestatus.id as wip_id', 
                'facilityno as facility_no',
                'contractno as contract_no',
                'custom',
                'contract_type',
                'salesid',
                'warehouseid',
                'area_no',
                DB::raw("
                    CASE
                        WHEN ex.is_free = 1 THEN 'M1F'
                        WHEN ex.M1H = 1 THEN 'M1H'
                        ELSE h.renovate_name
                    END as renovate_name
                "), //汰改種類
                )
            ->leftJoin('wipwholestatus_extra as ex', 'ex.wip_id', '=', 'wipwholestatus.id')
            ->leftJoin('renovate_type as h', 'h.renovate_type', '=', 'wipwholestatus.renovate_type')
            ->where('wipwholestatus.id', $wip_id)
            ->where('wipwholestatus.status', 1)
            ->first();
        //判斷新梯或MA
        if($wip->contract_type == 'A' || $wip->renovate_name == 'MA'){
            $wip->isNewMA = 1;
        }else{
            $wip->isNewMA = 0;
        }
        $wip->contract_type_name = $wip->contract_type=='A' ? '新梯' : '汰改('.$wip->renovate_name.')';
        $sales = User::getNameWithAccountById($wip->salesid);
        $warehouse = User::getNameWithAccountById($wip->warehouseid);
        $draf = Wipwhole::getDraftsPerson($wip->area_no, $wip->salesid);
        $draftsman = User::getNameWithAccountById($draf->account_id);
        $design = Wipwhole::getDesignerPerson($wip->contract_type);
        $designer = User::getNameWithAccountById($design->account_id);
        $marketing = Wipwhole::getMarketingPerson();
        $marketingperson = User::getNameWithAccountById($marketing->account_id);

        return [
            'wip'       => $wip,
            'sales'     => $sales,
            'warehouse' => $warehouse,
            'draftsman' => $draftsman,
            'designer'  => $designer,
            'marketing' => $marketingperson,
        ];
    }

    //建立
    public function store(Request $request)
    {
        //ddd($request->all());
        return $this->storeApprovalForm($request, [
            // 建立主表與明細
            'createModel' => function($request) {
                $model = SiteSurveyFile::create([
                    'wip_id'        => $request->wip_id,
                    'contract_type' => $request->contract_type,
                    //'contract_type_name'=> $request->contract_type_name,
                    'contract_no'   => $request->contract_no,
                    'custom'        => $request->custom,
                    'isNewMA'       => $request->isNewMA,
                    'facility_no'   => $request->facility_no,
                    'warehouse_id'  => $request->warehouse_id,
                    'sales_id'      => $request->sales_id,
                    'draftsman_id'  => $request->draftsman_id,
                    'designer_id'   => $request->designer_id,
                    'marketing_id'  => $request->marketing_id,
                    'track_length'  => $request->track_length,
                    //'product_info'  => $request->product_info,
                    'created_by'    => Auth::id(),
                    'created_at'    => now(),
                ]);
                //寫入附件
                if ($request->filled('attachments')) {
                    File::syncFiles($model, $request->attachments, 'site_survey_file', 'attachments');
                }
                return $model;
            },
            // 自訂主旨
            'subject' => function($model, $request) {
                return self::FLOW_TITLE . "：" . $request->facility_no . " " . $request->contract_no . " " . $request->custom;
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
                    'track_length',
                    //'product_info',
                ]);
                //更新附件
                if ($request->filled('attachments')) {
                    File::syncFiles($model, $request->attachments, 'site_survey_file', 'attachments');
                }
                //更新營技改圖附件
                if ($request->filled('attachments2')) {
                    File::syncFiles($model, $request->attachments2, 'site_survey_file', 'attachments2');
                }
            },
        ]);
    }

    //更改工勘資料上傳日(API)
    public function updateDate($id)
    {
        try {
            DB::beginTransaction();
            $model = SiteSurveyFile::where('id', $id)->firstOrFail();
            WipwholestatusExtra::updateOrInsert(
                ['wip_id' => $model->wip_id],
                ['site_survey_file_at' => $model->created_at]
            );
            DB::commit();
            return response()->json(['success' => true, 'message' => '工勘資料上傳日更新成功']);
        } catch (\Exception $e) {
            DB::rollBack();
            return error_response($e);
        }   
    }
}
