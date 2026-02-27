<?php
/*
    維保人員加班單 Controller(簽核)
    @author Eric
    @date 2026-02-05
*/

namespace App\Http\Controllers\Approval;

use App\Http\Controllers\FlowController;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Auth;

use App\Models\WorkerTool;
use App\Models\WorkerToolIssueForms;
use App\Models\WorkerToolIssueItems;
use App\Models\WMS\Facility;
use App\Models\WMS\LocationLog;

use App\Models\WMS\FaultNotificationJobHandling;
use App\Models\FaultNotificationOvertimeLog;

use App\Models\User;
use App\Http\Controllers\FileUploadController;
use App\Actions\Common\File;
use Carbon\Carbon;
use App\Models\WMS\HolidayCalendars;

class MaintenanceStaffOvertimeController extends FlowController implements HasMiddleware
{
    const FLOW_SLUG   = 'MaintenanceStaffOvertime'; // MaintenanceStaffOvertime
    const FLOW_HEIGHT = '180px'; // 簽核流程高度
    const FLOW_SCROLL = false; // 簽核流程是否啟用滾動條
    const FLOW_TITLE  = '維保人員加班單'; // 簽核流程標題
    const FLOW_VIEW   = 'pages.approval.maintenance_staff_overtime.index'; // 簽核流程 blade
    const FLOW_JS     = 'approval/maintenance_staff_overtime_form'; // 簽核流程 js

    public static function middleware(): array
    {
        return [
            //new Middleware('permission:menu.6014.view',    only: ['index']),
            //new Middleware('permission:menu.6014.create',  only: ['create', 'store']),
            //new Middleware('permission:menu.6014.edit',    only: ['edit', 'update']),
            //new Middleware('permission:menu.6014.delete',  only: ['destroy']),
        ];
    }
    // 開啟表單（新增）
    public function create(Request $request, $id = null)
    {
        // ddd($request->all());
        $area_no = User::where('id', Auth::id())->value('area_no');
        ddd($area_no);
        return $this->createApprovalForm([
            //主資料
            'mainData' => [
                // 'contract_no'           => $contract_no,
                // 'custom'                => $wips->first()?->custom ?? '',
                // 'address'               => $wips->first()?->address ?? '',
                'area_no'               => $area_no,
                // 'area_no_name'          => Area::txtShort($area_no),
            ],
            //明細資料
            // 'detailItems'   => $wips,
        ]);
    }

    private function get_form_data()
    {
        return [];
    }

    /**
     * 計算兩個經緯度之間的距離（公尺）
     *
     * @param float $lat1
     * @param float $lng1
     * @param float $lat2
     * @param float $lng2
     * @return float 距離（公尺）
     */
    function distanceInMeters($lat1, $lng1, $lat2, $lng2)
    {
        $earthRadius = 6371000; // 地球半徑（公尺）

        $lat1 = deg2rad($lat1);
        $lng1 = deg2rad($lng1);
        $lat2 = deg2rad($lat2);
        $lng2 = deg2rad($lng2);

        $dLat = $lat2 - $lat1;
        $dLng = $lng2 - $lng1;

        $a = sin($dLat / 2) ** 2 +
            cos($lat1) * cos($lat2) *
            sin($dLng / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }


    //顯示
    public function show($id)
    {
        $model = FaultNotificationOvertimeLog::with(['approvalRequest.currentUsers.user', 'attachments'])->where('id', $id)->firstOrFail();
        $facilityno = FaultNotificationJobHandling::where('id', $model->fault_notification_job_handling_id)
            ->value('facilityno');

        // 取得作番號的經緯度
        $facility = Facility::where('facilityno', $facilityno)->first();
        // ddd($model);
        return $this->showApprovalForm($model, [
            'mainData' => [
                'user'        => $model->user,
                // 'user_name'   => $model->user->name . '(' . $model->user->account_id . ')',
                'facilityno'   => $facilityno,
                'facility' => $facility ? $facility->toArray() : null,
                'id'                         => $model->id,
                'manual_overtime_start'       => $model->manual_overtime_start,
                'manual_overtime_end'         => $model->manual_overtime_end,
                'overtime_start' => $model->manual_overtime_start,
                'overtime_end'   => $model->manual_overtime_end,
                'overtime_hours'              => $model->overtime_hours,
                'overtime_reason'             => $model->overtime_reason,
                'overtime_compensation_type'  => $model->overtime_compensation_type,
                'faultNotificationOvertimeLog' => $model->toArray(),
                'attachments' => $model->attachments->map(function ($file) {
                    return [
                        'id' => $file->id,
                        'name' => $file->filename,
                        'url' => $file->url(),
                        'size' => $file->size,
                        'size_formatted' => $this->formatBytes($file->size),
                    ];
                }),
            ],
            //下拉選項
            'options'       => [
                // 'users'     => $users,
            ],
            'detailItems'   => [],
        ]);
    }

    //建立(一開始建立起草人發布表單)
    public function store(Request $request)
    {

        $userId = Auth::id();
        $manualStart = $request->manual_overtime_start;
        $manualEnd = $request->manual_overtime_end;
        $overtimeHours = $request->overtime_hours;

        $result = $this->determineOvertimeType($userId, $manualStart, $manualEnd, $overtimeHours);
        // ddd($result);
        $overtime_type = $result['overtime_type'];
        $overtime_extra_type = $result['overtime_extra_type'];


        return $this->storeApprovalForm($request, [
            // 建立主表與明細
            'createModel' => function ($request) use ($overtime_extra_type, $overtime_type) {

                // 2️⃣ 修改主表資料
                $model = FaultNotificationOvertimeLog::updateOrCreate(
                    [
                        'id' => $request['id'], // 唯一條件
                    ],
                    [
                        'facilityno'      => $request['facilityno'],
                        'overtime_hours'  => $request['overtime_hours'],
                        'manual_overtime_start' => $request['manual_overtime_start'],
                        'manual_overtime_end'   => $request['manual_overtime_end'],
                        'overtime_reason' => $request['overtime_reason'],
                        'overtime_compensation_type' => $request['overtime_compensation_type'],
                        'overtime_type'  => $overtime_type,
                        'overtime_extra_type' => $overtime_extra_type,
                        'created_by'      => Auth::user()->id,
                        'created_at'      => now(),
                        'is_leader_countersigned' =>  Auth::user()->hasRole('🧊維修保養人員-組長加簽') ?? false,
                        'updated_by'      => Auth::user()->id,
                        'updated_at'      => now(),
                    ]
                );

                //寫入附件
                if ($request->filled('attachments')) {
                    File::syncFiles($model, $request->attachments, 'maintenance_overtime_form', 'attachments');
                }

                return $model;
            },

            $user_name = Auth::user()->name . '(' . Auth::user()->account_id . ')',

            // 自訂主旨
            'subject' => function ($model, $request) use ($user_name) {
                $create_date = $model->overtime_start
                    ? Carbon::parse($model->overtime_start)->format('Y-m-d')
                    : now()->format('Y-m-d');
                return self::FLOW_TITLE . "： 加班日期:" . $create_date  . "  " . $user_name;
            },
        ]);
    }

    // 更新資料，可能是編輯或簽核時更新
    public function update(Request $formData, $uuid)
    {
        // ddd($request->all());
        return $this->updateApprovalForm($formData, $uuid, [
            // 更新主表
            'updateModel' => function ($model, $request) {
                //智能更新主表
                $this->smartUpdate($model, $request, [
                    'overtime_reason', // 加班事由
                    'manual_overtime_start', // 手動加班開始時間
                    'manual_overtime_end', // 手動加班結束時間
                    'overtime_hours', // 加班時數
                    'overtime_compensation_type', // 加班補償類型
                    'overtime_type', // 加班類型
                    'overtime_extra_type', // 加班額外類型
                    'updated_by', // 最後修改者員工編號
                    'created_by', // 建立者員工id
                    'created_at', // 建立時間
                    'updated_at', // 最後修改時間
                    'area_no', // 區域編號
                ]);

                //更新附件
                if ($request->filled('attachments')) {
                    File::syncFiles($model, $request->attachments, 'maintenance_overtime_form', 'attachments');
                }
            },
        ]);
    }


    // 判斷加班類型
    public function determineOvertimeType($userId, $manualStart, $manualEnd, $overtimeHours)
    {
        $result = [
            'overtime_type' => 'legal',          // 法規內/法規外
            'overtime_extra_type' => null,       // 法規外分類 01~04
            'overtime_extra_hours' => 0,         // 法規外計算時數
            'overtime_extra_multiplier' => 1,    // 法規外倍率
        ];

        $manualStartDate = Carbon::parse($manualStart)->toDateString();
        $dayOfWeek = Carbon::parse($manualStart)->dayOfWeek; // 0 = Sunday, 6 = Saturday

        // 判斷是否國定假日
        $isHoliday = HolidayCalendars::where('date', $manualStartDate)
            ->where('isHoliday', 1)
            ->exists();

        $isWeekendOrHoliday = $dayOfWeek == Carbon::SATURDAY
            || $dayOfWeek == Carbon::SUNDAY
            || $isHoliday;

        // 判斷單日法規內/外
        if (!$isWeekendOrHoliday && $overtimeHours > 4) {
            $result['overtime_type'] = 'extra';
            $result['overtime_extra_type'] = '01';
            $result['overtime_extra_hours'] = $overtimeHours - 4;
            $result['overtime_extra_multiplier'] = 2;
        } elseif ($isWeekendOrHoliday && $overtimeHours > 12) {
            $result['overtime_type'] = 'extra';
            $result['overtime_extra_type'] = '02';
            $result['overtime_extra_hours'] = $overtimeHours - 12;
            $result['overtime_extra_multiplier'] = 2;
        } elseif ($isHoliday && $overtimeHours <= 8) {
            $result['overtime_type'] = 'extra';
            $result['overtime_extra_type'] = '03';
            $result['overtime_extra_hours'] = 8; // 以 8 小時計算
            $result['overtime_extra_multiplier'] = 1;
        } elseif ($isWeekendOrHoliday && $overtimeHours > 8 && !$isHoliday) {
            $result['overtime_type'] = 'extra';
            $result['overtime_extra_type'] = '04';
            $result['overtime_extra_hours'] = $overtimeHours - 8;
            $result['overtime_extra_multiplier'] = 2;
        }

        // 判斷每月累計
        $startOfMonth = Carbon::parse($manualStart)->startOfMonth();
        $endOfMonth   = Carbon::parse($manualStart)->endOfMonth();

        // 取得該使用者該月加班時數總和
        $monthlyOvertimeHours = FaultNotificationOvertimeLog::query()
            ->join(
                'approval_requests',
                'approval_requests.id',
                '=',
                'fault_notification_overtime_logs.approval_requests_id'
            )
            ->where('fault_notification_overtime_logs.created_by', $userId)
            ->whereBetween(
                'fault_notification_overtime_logs.manual_overtime_start',
                [$startOfMonth, $endOfMonth]
            )
            // 排除 rejected(4)、cancelled(5)
            ->whereNotIn('approval_requests.status', [4, 5])
            ->select(
                'fault_notification_overtime_logs.overtime_hours',
                'fault_notification_overtime_logs.manual_overtime_start'
            )
            ->get()
            ->sum(function ($log) {
                $logDate = Carbon::parse($log->manual_overtime_start)->toDateString();

                $isHoliday = HolidayCalendars::where('date', $logDate)
                    ->where('isHoliday', 1)
                    ->exists();

                // 國定假日 ≤ 8 小時 → 不納入月/季上限
                if ($isHoliday && $log->overtime_hours <= 8) {
                    return 0;
                }

                return $log->overtime_hours;
            });

        if (!$isHoliday && ($monthlyOvertimeHours + $overtimeHours) > 54) {
            $result['overtime_type'] = 'extra';
        }

        // 判斷每季累計
        $month = Carbon::parse($manualStart)->month;
        $quarter = ceil($month / 3);
        $startOfQuarter = Carbon::create(Carbon::parse($manualStart)->year, ($quarter - 1) * 3 + 1, 1)->startOfDay();
        $endOfQuarter   = Carbon::create(Carbon::parse($manualStart)->year, $quarter * 3, 1)->endOfMonth()->endOfDay();

        $quarterlyOvertimeHours = FaultNotificationOvertimeLog::where('created_by', $userId)
            ->whereBetween('manual_overtime_start', [$startOfQuarter, $endOfQuarter])
            ->get()
            ->sum(function ($log) {
                $logDate = Carbon::parse($log->manual_overtime_start)->toDateString();
                $isHoliday = HolidayCalendars::where('date', $logDate)
                    ->where('isHoliday', 1)
                    ->exists();
                if ($isHoliday && $log->overtime_hours <= 8) return 0;
                return $log->overtime_hours;
            });

        if (!$isHoliday && ($quarterlyOvertimeHours + $overtimeHours) > 138) {
            $result['overtime_type'] = 'extra';
        }

        return $result;
    }
}
