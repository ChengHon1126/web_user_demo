<?php
/*
    裝試機汰改日誌
    @author Zeke
    @date 2025-07-20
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
use App\Enums\Area;
use App\Models\User;
use App\Models\ApprovalRequest;
use App\Models\InstallDailyLog;
use App\Models\InstallDailyLogDetail;
use App\Services\FacilityWorkHourService;

class InstallDailyLogController extends FlowController implements HasMiddleware
{
    const FLOW_SLUG   = 'InstallDailyLog';
    const FLOW_HEIGHT = '80px';
    const FLOW_SCROLL = false;
    const FLOW_TITLE  = '裝試機汰改日誌';
    const FLOW_VIEW   = 'pages.approval.install_daily_log.index';
    const FLOW_JS     = 'approval/install_daily_log';

    //權限
    public static function middleware(): array
    {
        return [
            //new Middleware('permission:menu.6003.view',    only: ['index']),
            new Middleware('permission:menu.6003.create',  only: ['create', 'store']),
            new Middleware('permission:menu.6003.edit',    only: ['edit', 'update']),
            //new Middleware('permission:menu.6003.delete',  only: ['destroy']),
        ];
    }

    //顯示
    public function show($id)
    {
        $model = InstallDailyLog::with(['details', 'creator'])->where('log_id', $id)->firstOrFail();
        return $this->showApprovalForm($model, [
            'mainData' => [
                'apply_date' => $model->apply_date,
                'confirmed1' => $model->confirmed1,
                'confirmed2' => $model->confirmed2,
                'confirmed3' => $model->confirmed3,
            ],
            'detailItems' => $model->details,
        ]);
    }

    //新增
    public function create()
    {
        $area_no = Auth::user()->area_no;
        $havePermit = !empty($area_no);//可提交的權限
        session(['area_no' => $area_no]);
        return $this->createApprovalForm([
            //主資料
            'mainData' => [
                'apply_date' => now()->format('Y-m-d'),
                'confirmed1' => false,
                'confirmed2' => false,
                'confirmed3' => false,
            ],
        ], [
            'havePermit' => $havePermit,
        ]);
    }

    //建立
    public function store(Request $request)
    {
        return $this->storeApprovalForm($request, [
            // 建立主表與明細
            'createModel' => function($request) {
                $model = InstallDailyLog::create([
                    'apply_date' => $request->apply_date,
                    'area_no'    => $request->area_no,
                    'confirmed1' => $request->boolean('confirmed1'),
                    'confirmed2' => $request->boolean('confirmed2'),
                    'confirmed3' => $request->boolean('confirmed3'),
                    'created_by' => Auth::id(),
                    'created_at' => now(),
                ]);

                // 寫入明細
                foreach ($request->detail as $item) {
                    InstallDailyLogDetail::create([
                        'log_id'        => $model->log_id,
                        'work_type'     => $item['work_type'],
                        'wip_id'        => $item['wip_id'],
                        'facility_no'   => $item['facility_no'],
                        'standard_hours'=> $item['standard_hours'],
                        'stage'         => $item['stage'],
                        'hours'         => $item['hours'],
                        'is_completed'  => isset($item['is_completed']) ? 1 : 0,
                    ]);
                }

                return $model;
            },
            // 自訂主旨
            'subject' => function($model, $request) {
                return self::FLOW_TITLE . "：" . Auth::user()->name ."{$model->apply_date}";
            },
        ]);
    }
    
    //更新
    public function update(Request $formData, $uuid)
    {
        return $this->updateApprovalForm($formData, $uuid, [
            // 更新主表與明細
            'updateModel' => function($model, $request) {
                //ddd($request->all());
                //智能更新主表
                $this->smartUpdate($model, $request, [
                    'apply_date',
                ]);
                // 更新明細
                if($request->has('detail')) {
                    InstallDailyLogDetail::where('log_id', $model->id)->delete();
                    foreach ($request->detail as $item) {
                        InstallDailyLogDetail::create([
                            'log_id'        => $model->log_id,
                            'work_type'     => $item['work_type'],
                            'wip_id'        => $item['wip_id'],
                            'facility_no'   => $item['facility_no'],
                            'standard_hours'=> $item['standard_hours'],
                            'stage'         => $item['stage'],
                            'hours'         => $item['hours'],
                            'is_completed'  => isset($item['is_completed']) ? 1 : 0,
                        ]);
                    }
                }
            },
        ]);
    }

    
    //取得標準工時
    public function getStandardHours(Request $request)
    {
        try {
            /* $response = Http::timeout(10)
                ->get('https://www.masada.com.tw/wms/bonus/installAndDebug/findFaciltiyWorkHour_gary.php', [
                    'no' => $request->no,
                    'type' => $request->type,
                    'date' => $request->date,
                ]); */
            $service = new FacilityWorkHourService();
            $workHour = $service->findFacilityWorkHour(
                $request->no,
                $request->type,
            );
            //ddd($workHour);


            /* if ($response->successful()) {
                $data = $response->json(); */
                return response()->json([
                    'success' => true,
                    'hours' => $workHour['hours'] ?? '你失敗了',
                ]);
            //}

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
    
    //取得被派工的作番
    public function workers_facility(Request $request)
    {
        $dbWMS = DB::connection('wms_old');
        $wip_ids = DB::table('install_daily_team')
            ->select('wip_id')
            ->where('work_type', $request->work)
            ->where('user_id', auth()->id())
            ->pluck('wip_id') 
            ->toArray();
        $facilities = $dbWMS->table('wipwholestatus')
            ->select('id', 'facilityno')
            ->where('facilityno', 'like', '%' . $request->q . '%')
            ->where('status', 1)      
            ->when(!Auth::user()->isSuperAdmin(), function ($query) use ($wip_ids) {
                $query->whereIn('id', $wip_ids);
            })
            ->get();
        return response()->json($facilities);
    }

    //取得被派工的作番總工時
    public function total_hours(Request $request)
    {
        $dbWMS = DB::connection('wms_old');
        $wip_ids = DB::table('install_daily_team')
            ->select('wip_id')
            ->where('work_type', $request->work)
            ->where('user_id', auth()->id())
            ->pluck('wip_id') 
            ->toArray();
        $facilities = $dbWMS->table('wipwholestatus')
            ->select('id', 'facilityno')
            ->where('facilityno', 'like', '%' . $request->q . '%')
            ->where('status', 1)
            ->whereIn('id', $wip_ids)
            ->get();
        return response()->json($facilities);
    }
}
