<?php
/*
    工勘 / 工事組長日報表
    @author Zeke
    @date 2025-02-01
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
use App\Models\WorkLeaderDailyLog;
use App\Models\WorkLeaderDailyLogDetail;
use App\Models\WMS\Wipwholestatus;
use App\Models\WMS\WipwholestatusExtra;
use App\Enums\WipwholeEnum;


class WorkLeaderDailyLogController extends FlowController implements HasMiddleware
{
    const FLOW_SLUG   = 'WorkLeaderDailyLog';
    const FLOW_HEIGHT = '80px';
    const FLOW_SCROLL = false;
    const FLOW_TITLE  = '工勘 / 工事組長日報表';
    const FLOW_VIEW   = 'pages.approval.work_leader_daily_log.index';
    const FLOW_JS     = 'approval/work_leader_daily_log';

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
        $model = WorkLeaderDailyLog::with(['details'])->where('id', $id)->firstOrFail();
        extract($this->get_form_data());
        return $this->showApprovalForm($model, [
            'mainData' => [
                'apply_date'                => $model->apply_date,
                'identity_type'             => $model->identity_type,
                'identity_type_name'        => ($model->identity_type == 1) ? '工勘' : '工事組長',
                'area_no'                   => $model->area_no,
                'area_no_name'              => Area::txtShort($model->area_no),
                'created_by'                => $model->created_by,
                'created_at'                => $model->created_at,
                'details'                   => $model->details,
            ],
            'options'  => [
                'my_facility_no'   => $my_facility_no,
                'site_status'    => [
                    'A' => WipwholeEnum::siteStatus('A'),//新梯
                    'B' => WipwholeEnum::siteStatus('B'),//汰改
                ],
                'elevator_status'  => WipwholeEnum::elevatorStatus(),
            ],
        ]);
    }

    //新增
    public function create(Request $request)
    {
        extract($this->get_form_data());
        session(['area_no' => auth()->user()->area_no]);
        $identity_type = ($post_name == '工程勘查主任') ? 1 : 2; // 1工勘人員, 2工事組長
        if($isSuperAdmin){
            $identity_type = 2; // 超級管理員
        }
        return $this->createApprovalForm([
            'mainData' => [
                'apply_date'            => date('Y-m-d'),
                'identity_type'         => $identity_type,
                'identity_type_name'    => ($identity_type == 1) ? '工勘' : '工事組長',
                'details'               => [],
            ],
            'options'  => [
                'my_facility_no'   => $my_facility_no,
                'site_status'    => [
                    'A' => WipwholeEnum::siteStatus('A'),//新梯
                    'B' => WipwholeEnum::siteStatus('B'),//汰改
                ],
                'elevator_status'  => WipwholeEnum::elevatorStatus(),
            ],
            'others'    => [ 
                'post_name' => $post_name,             
                'details_empty' => [
                    'wip_id'            => '',
                    'facility_no'       => '',
                    'custom'            => '',
                    'work_no'           => '',
                    'hours'             => '',
                    'remark'            => '',
                ],
            ],
        ]);
    }

    //取得表單資料
    protected function get_form_data()
    {
        $account_id = Auth::user()->account_id;
        $post_name = Auth::user()->post_name;
        $isSuperAdmin = Auth::user()->isSuperAdmin();
        //取得我的作番號
        $my_facility_no = Wipwholestatus::select(
                'wipwholestatus.id as wip_id',
                'facilityno as facility_no',
                'contract_type',
                'custom',
            )
            ->leftJoin('wipwholestatus_extra as ex', 'ex.wip_id', '=', 'wipwholestatus.id')
            ->where('status', 1)
            ->when(!$isSuperAdmin && $post_name == '工程勘查主任', function ($query) use ($account_id) {
                $query->where('warehouseid', $account_id);
            })
            ->when(!$isSuperAdmin && $post_name == '工事組長', function ($query) use ($account_id) {
                $query->where('surveyor', $account_id);
            })
            ->when(!$isSuperAdmin && $post_name != '工程勘查主任' && $post_name != '工事組長', function ($query) use ($account_id) {
                $query->limit(0);
            })
            //->orderBy('facilityno')
            ->get();
        //ddd($my_facility_no);
        return [
            'my_facility_no'    => $my_facility_no,
            'post_name'         => $post_name,
            'isSuperAdmin'      => $isSuperAdmin,
        ];
    }

    //建立
    public function store(Request $request)
    {
        return $this->storeApprovalForm($request, [
            // 建立主表與明細
            'createModel' => function ($request) {
                $model = WorkLeaderDailyLog::create([
                    'identity_type'         => $request->identity_type,
                    'apply_date'            => $request->apply_date,
                    'area_no'               => $request->area_no,
                    'dept_id'               => Auth::user()->dept_id,
                    'created_by'            => Auth::id(),
                    'created_at'            => now(),
                ]);
                // 寫入明細
                foreach ($request->details as $item) {
                    WorkLeaderDailyLogDetail::create([
                        'parent_id'         => $model->id,
                        'wip_id'            => $item['wip_id'],
                        'facility_no'       => $item['facility_no'],
                        'custom'            => $item['custom'],
                        'work_no'           => $item['work_no'],
                        'site_status'       => $request->identity_type==1 ? $item['site_status'] : null,
                        'elevator_status'   => $request->identity_type==2 ? $item['elevator_status'] : null,
                        'hours'             => $item['hours'],
                        'remark'            => $item['remark'],
                    ]);
                }
                //回填大日程
                $this->updateWip($model);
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
                    'apply_date',
                ]);
                // 更新明細
                if ($request->has('details')) {
                    WorkLeaderDailyLogDetail::where('parent_id', $model->id)->delete();
                    foreach ($request->details as $item) {
                        WorkLeaderDailyLogDetail::create([
                            'parent_id'         => $model->id,
                            'wip_id'            => $item['wip_id'],
                            'facility_no'       => $item['facility_no'],
                            'custom'            => $item['custom'],
                            'work_no'           => $item['work_no'],
                            'site_status'       => $model->identity_type==1 ? $item['site_status'] : null,
                            'elevator_status'   => $model->identity_type==2 ? $item['elevator_status'] : null,
                            'hours'             => $item['hours'],
                            'remark'            => $item['remark'],
                        ]);
                    }
                }
            },
            'onStep' => [
                'START' => function($model, $formData, $request) {
                    //回填大日程
                    $this->updateWip($model);
                },
            ],
        ]);
    }

    //工勘狀態及電梯狀態回填大日程
    public function updateWip($model)
    {
        try {
            DB::beginTransaction();
            foreach ($model->details as $detail) {                
                /* $wip = Wipwholestatus::find($detail->wip_id);
                $now = now();
                $date = date('Y-m-d'); */
                if($model->identity_type == 1){
                    WipwholestatusExtra::updateOrCreate(
                        ['wip_id' => $detail->wip_id],
                        [
                            'site_status' => $detail->site_status,
                        ]
                    );
                    /* WipwholestatusChanges::create([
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
                    ]); */
                }elseif($model->identity_type == 2){
                    WipwholestatusExtra::updateOrCreate(
                        ['wip_id' => $detail->wip_id],
                        [
                            'elevator_status' => $detail->elevator_status,
                        ]
                    );
                    /* WipwholestatusChanges::create([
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
                    ]); */
                }
            }
            DB::commit();
            return response()->json(['success' => true, 'message' => '工勘狀態及電梯狀態回填大日程成功']);
        } catch (\Exception $e) {
            DB::rollBack();
            return error_response($e);
        }
    }
}
