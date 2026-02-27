<?php
/*
    工勘資料上傳
    @author Zeke
    @date 2025-12-24
*/

namespace App\Http\Controllers\Approval;

use App\Http\Controllers\FlowController;
use App\Http\Controllers\Controller;
use App\Models\BPM\EkpDailyReportIndirect;
use App\Models\WMS\HolidayCalendars;
use App\Models\WorkLog;
use Carbon\Carbon;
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

class WorkLogController extends FlowController implements HasMiddleware
{
    const FLOW_SLUG   = 'WorkLog';
    const FLOW_HEIGHT = '160px';
    const FLOW_SCROLL = false;
    const FLOW_TITLE  = '工作日誌';
    const FLOW_VIEW   = 'pages.approval.work_log.index';
    const FLOW_JS     = 'approval/work_log';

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
        $model = WorkLog::where('id', $id)->firstOrFail();
        extract( $this->get_form_data());
        //session(['condition_data' => $isManager]);
        session(['condition_data' => [
            'isManager' => $isManager,
        ]]);
        return $this->showApprovalForm($model, [
            'mainData' => [
                'content_morning' => $model->content_morning,
                'content_afternoon' => $model->content_afternoon,
                'assistance' => $model->assistance,
                'application_date' => $model->application_date,
                'isManager' => $model->isManager,
                'attachments' => FileResource::collection($model->attachments),
            ]
        ]);
    }

    //新增
    public function create()
    {
        extract( $this->get_form_data());
        //session(['condition_data' => $isManager]);
        session(['condition_data' => [
            'isManager' => $isManager,
        ]]);
        return $this->createApprovalForm([
            //主資料
            'mainData' => [
                'application_date' => now()->format('Y-m-d'),
                'isManager' => $isManager,
            ],
        ]);
    }

    //取得表單資料
    protected function get_form_data(){
        // 判斷是否協理級以上
        $isManager = Auth::user()->isManager() ? 1 : 0;
//        $isManager = 1;
        return [
            'isManager' => $isManager,
        ];
    }

    //建立
    public function store(Request $request)
    {
        return $this->storeApprovalForm($request, [
            // 建立主表與明細
            'createModel' => function($request) {
                $model = WorkLog::create([
                    'area_no' => $request->area_no ?? 'Y',
                    'content_morning' => $request->content_morning,
                    'content_afternoon' => $request->content_afternoon,
                    'assistance' => $request->assistance,
                    'application_date' => $request->application_date,
                    'created_by' => Auth::id(),
                    'created_at' => now(),
                ]);
                //寫入附件
                if ($request->filled('attachments')) {
                    File::syncFiles($model, $request->attachments, 'work_log', 'attachments');
                }
                return $model;
            },
            // 自訂主旨
            'subject' => function($model, $request) {
                $weekDay = Carbon::parse($request->application_date)->locale('zh_TW')->isoFormat('dd');
                return self::FLOW_TITLE . "：" . $request->application_date . " ({$weekDay}) " . $model->creator->name;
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
                    'application_date',
                    'content_morning',
                    'content_afternoon',
                    'assistance',
                ]);
                //更新附件
                if ($request->filled('attachments')) {
                    File::syncFiles($model, $request->attachments, 'work_log', 'attachments');
                }
            },
        ]);
    }
    /**
     * 檢查指定日期是否已填寫日誌
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkExists(Request $request)
    {
        $request->validate([
            'application_date' => 'required|date',
            'account_id' => 'nullable|string', // 選填,預設為當前使用者
        ]);

        $accountId = $request->account_id ?? Auth::user()->account_id;
        $applicationDate = $request->application_date;

        // ✅ 檢查假日
        $isHoliday = HolidayCalendars::isHoliday($applicationDate);
        if ($isHoliday) {
            return response()->json([
                'exists' => false,
                'is_holiday' => true,
                'message' => '該日期為假日',
            ]);
        }

        // ✅ 查詢新版 WorkLog
        $workLog = WorkLog::whereHas('creator', function ($query) use ($accountId) {
            $query->where('account_id', $accountId);
        })
            ->where('application_date', $applicationDate)
            ->first();

        if ($workLog) {
            return response()->json([
                'exists' => true,
                'is_holiday' => false,
                'source' => '新版OA',
                'data' => [
                    'id' => $workLog->id,
                    'content_morning' => $workLog->content_morning,
                    'content_afternoon' => $workLog->content_afternoon,
                    'created_at' => $workLog->created_at->format('Y-m-d H:i:s'),
                ],
            ]);
        }

        // ✅ 查詢舊版 BPM 日誌
        $bpmLog = EkpDailyReportIndirect::whereHas('user', function ($query) use ($accountId) {
            $query->where('fd_no', $accountId);
        })
            ->where('fd_apply_date', $applicationDate)
            ->first();

        if ($bpmLog) {
            return response()->json([
                'exists' => true,
                'is_holiday' => false,
                'source' => '藍凌',
                'data' => [
                    'detail_morning' => strip_tags($bpmLog->fd_detail_afternoon ?? ''),
                    'detail_afternoon' => strip_tags($bpmLog->fd_detail ?? ''),
                    'created_at' => $bpmLog->fd_create_time,
                ],
            ]);
        }

        // ✅ 未填寫
        return response()->json([
            'exists' => false,
            'is_holiday' => false,
            'message' => '尚未填寫日誌',
        ]);
    }
}
