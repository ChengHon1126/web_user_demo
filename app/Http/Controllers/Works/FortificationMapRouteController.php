<?php
/*
    工事人員路徑圖
    @author Eric
    @date 2025-11-14
*/

namespace App\Http\Controllers\Works;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use App\Models\T8\ComPerson;
use App\Models\WMS\Account;
use App\Models\WMS\LocationLog;
use App\Models\WMS\Facility;
use App\Models\WMS\Wipwholestatus;
use App\Models\WMS\HolidayCalendars;
use App\Models\User;
use Carbon\Carbon;


use Illuminate\Support\Facades\DB;
use App\Actions\Common\OldWms;

class FortificationMapRouteController extends Controller
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.6005.view',    only: ['index', 'data']),
        ];
    }
    //列表
    public function index($account_id)
    {
        return view('pages.works.map.fortificationStaffRoute', [
            'user_id' => $account_id
        ]);
    }


    /**
     * 部門 位置
     */
    protected array $departments = [
        [
            'area' => 'T',
            'areaName' => '桃竹區',
            'lat' => 24.9836039,
            'lng' => 121.2651804,
        ],
        [
            'area' => 'N',
            'areaName' => '北區',
            'lat' => 25.0571465,
            'lng' => 121.460719,
        ],
        [
            'area' => 'Y',
            'areaName' => '宜花區',
            'lat' => 24.6927434,
            'lng' => 121.7709615,
        ],
        [
            'area' => 'C',
            'areaName' => '中區',
            'lat' => 24.1241529,
            'lng' => 120.6273732,
        ],
        [
            'area' => 'J',
            'areaName' => '嘉南區',
            'lat' => 23.0067487,
            'lng' => 120.2590596,
        ],
        [
            'area' => 'K',
            'areaName' => '高屏區',
            'lat' => 22.6408761,
            'lng' => 120.3449779,
        ],
    ];

    /**
     * 根據使用者 area_no 取得起點經緯度
     *
     * @param string $areaNo
     * @return array|null
     */
    public function getStartLocationByArea(string $areaNo): ?array
    {
        foreach ($this->departments as $dept) {
            if ($dept['area'] === $areaNo) {
                return [
                    'lat' => $dept['lat'],
                    'lng' => $dept['lng'],
                    'area' => $dept['area'],
                    'areaName' => $dept['areaName'],
                ];
            }
        }

        return null; // 找不到對應區域
    }

    public function data($account_id, Request $request)
    {
        try {
            if (!$account_id) {
                return response()->json([
                    'status' => 'fail',
                    'msg' => 'account_id is required'
                ]);
            }

            // 前端參數
            $mode       = $request->input('mode', 'single');      // single / range
            $start_mode = (int)$request->input('start_mode', 0);  // 1 = 套用公司起點
            $date       = $request->input('date', date('Y-m-d'));
            $start      = $request->input('start');
            $end        = $request->input('end');

            // 查詢日期
            $checkDate = ($mode === 'single') ? $date : ($start ?: $date);

            // 判斷是否國定假日
            $isHoliday = HolidayCalendars::query()
                ->whereDate('date', $checkDate)
                ->where('isHoliday', 1)
                ->exists();

            // 取得使用者範圍與預設起點
            $accountProfile = User::findFullProfileByAccountId($account_id);
            $areas = $accountProfile['areas'] ?? [];
            $startLocation = null;
            if ($start_mode === 1 && !empty($areas)) {
                $startLocation = $this->getStartLocationByArea($areas[0]['area_no']);
            }

            // 建立查詢
            $locationQuery = LocationLog::query()
                ->where('account_id', $account_id)
                ->where(function ($query) {
                    $query->whereNull('checkin')
                        ->orWhere('checkin', '<>', 3);
                });

            // 平日 & 起點模式單日查詢 → 從 08:30 開始
            if ($start_mode === 1 && !$isHoliday && $mode === 'single') {
                $weekDay = Carbon::parse($checkDate)->dayOfWeek; // 0=日, 1=一, ... 6=六
                if ($weekDay >= 1 && $weekDay <= 5) {
                    $startTime = Carbon::parse($checkDate)->setTime(8, 30);
                    $locationQuery->where('upload_time', '>=', $startTime->toDateTimeString());
                }
            }

            // 根據查詢模式設定日期範圍
            if ($mode === 'single') {
                $locationQuery->whereDate('upload_time', $checkDate);
            } else {
                $startTime = $start ?: $date;
                $endTime   = $end ?: $startTime;
                $locationQuery->whereBetween('upload_time', [
                    $startTime,
                    $endTime
                ]);
            }

            // 取得結果
            $result_location_log = $locationQuery->orderBy('upload_time', 'asc')->get();

            // 處理預設起點
            $processedLog = [];
            $weekDay = Carbon::parse($checkDate)->dayOfWeek;
            $defaultTime = Carbon::parse($checkDate)->setTime(8, 30);

            foreach ($result_location_log as $idx => $log) {
                $logTime = Carbon::parse($log->upload_time);

                if ($start_mode === 1 && !$isHoliday && $weekDay >= 1 && $weekDay <= 5) {
                    // 平日起點模式 → 第一筆設定公司起點
                    if ($idx === 0) {
                        $log->latitude = $startLocation['lat'] ?? $log->latitude;
                        $log->longitude = $startLocation['lng'] ?? $log->longitude;
                        $log->upload_time = $defaultTime->toDateTimeString();
                    }
                    // 第二筆以後保留原始定位
                }

                $processedLog[] = $log;
            }



            // 2️⃣ facilityData
            $result_facilityData = DB::connection('wms_old')
                ->table('facility as f')
                ->select(
                    'f.latitude',
                    'f.longitude',
                    'f.contractno',
                    'f.facilityno',
                    'f.address',
                    'f.repairername',
                    'f.repairerid',
                    'a.name'
                )
                ->leftJoin(DB::raw('account a'), function ($join) {
                    $join->on(
                        DB::raw("a.accountid"),
                        DB::raw("CASE WHEN f.contractno LIKE '%-%' THEN SUBSTRING_INDEX(f.contractno, '-', 1) ELSE f.contractno END")
                    );
                })
                ->leftJoin('wipwholestatus as w', 'f.facilityno', '=', 'w.facilityno')
                ->where('w.status', 1)
                ->where('f.repairerid', $account_id)
                ->get();

            // 3️⃣ wipwholestatus
            $result_wipwholestatus = Wipwholestatus::with(['tryrunTeam', 'installTeam'])
                ->where('status', 1)
                ->where(function ($q) use ($account_id) {
                    $q->whereHas('tryrunTeam', fn($qq) => $qq->where('tryrun_team', 'like', "%$account_id%"))
                        ->orWhereHas('installTeam', fn($qq) => $qq->where('installation_team', 'like', "%$account_id%"))
                        ->orWhere('warehouseid', $account_id);
                })
                ->get()
                ->map(function ($w) {
                    $contract_id = str_contains($w->contractno, '-')
                        ? explode('-', $w->contractno)[0]
                        : $w->contractno;

                    $contract_account = Account::where('accountid', $contract_id)->first();

                    return [
                        'latitude' => $w->latitude,
                        'longitude' => $w->longitude,
                        'contractno' => $w->contractno,
                        'facilityno' => $w->facilityno,
                        'address' => $w->address,
                        'contract_account_name' => $contract_account?->name,
                        'login_account_name' => Account::where('accountid', $w->login_account_id)->value('name'),
                        'login_account_accountid' => $w->login_account_id,
                    ];
                });

            return response()->json([
                'status' => 'success',
                'data' => $result_location_log,
                'data_facility' => $result_facilityData,
                'data_wipwholestatus' => $result_wipwholestatus,
                'user_data' => User::findFullProfileByAccountId($account_id),
                'msg' => '成功',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ]);
        }
    }
}
