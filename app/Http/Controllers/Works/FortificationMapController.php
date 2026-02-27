<?php
/*
    工事人員及時定位
    @author Eric
    @date 2025-10-28
*/

namespace App\Http\Controllers\Works;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use App\Models\T8\ComPerson;
use App\Models\WMS\LocationLast;
use App\Models\WMS\PositioningAbnormality;
use App\Models\WMS\Account;
use App\Models\WMS\Wipwholestatus;

use Illuminate\Support\Facades\DB;
use App\Actions\Common\OldWms;

class FortificationMapController extends Controller
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.6005.view',    only: ['index', 'data']),
        ];
    }
    //列表
    public function index()
    {
        return view('pages.works.map.fortificationStaff');
    }


    public function data(Request $request)
    {
        try {
            $user = Auth::user();
            $user_id = $user->account_id;

            $check_res = $this->checkDepartT8($user_id); // 判斷權限
            $check_res = $check_res ? 'all' : $user_id;
            // ddd($check_res,$user_id);exit;

            $result_account_array = $this->getGonShiDataMember($check_res); // T8 取得人員資料
            // ddd($result_account_array);exit;    
            $accountIds = array_column($result_account_array, 'PersonId');
            if (empty($accountIds)) $accountIds = ['']; // 防空陣列

            // 查 location_last 用 Eloquent
            $latestSearchDate = PositioningAbnormality::max('search_date');

            $paSub = PositioningAbnormality::select('account_id', DB::raw('MAX(positioning_abnormality_id) as last_id'))
                ->where('search_date', $latestSearchDate)
                ->groupBy('account_id');

            $result_location_last = LocationLast::with([
                'businessPhone:id,accountid,phone_number',
                'account.roleT8:id',
                'account.departT8:id',
                'positioningAbnormality' => function ($query) use ($paSub) {
                    $query->joinSub($paSub, 'pa_sub', function ($join) {
                        $join->on('positioningabnormality.account_id', '=', 'pa_sub.account_id')
                            ->on('positioningabnormality.positioning_abnormality_id', '=', 'pa_sub.last_id');
                    });
                }
            ])

                ->whereIn('account_id', $accountIds)
                ->orderByDesc('upload_time')
                ->get();



            // 建立 T8 資料 map（人員基本資料）
            $accountMap = [];
            foreach ($result_account_array as $acc) {
                $accountMap[$acc['PersonId']] = [
                    'depart_name' => $acc['DeptName'] ?? '',
                    'post_name'   => $acc['PostName'] ?? '',   // 👈 新增：職位
                    'tel'         => preg_replace("/\D/", "", $acc['Phone'] ?? '')
                ];
            }

            // 合併到 Eloquent 查回來的 result_location_last
            $result_location_last->transform(function ($loc) use ($accountMap) {
                if (isset($accountMap[$loc->account_id])) {
                    $map = $accountMap[$loc->account_id];

                    // 部門
                    $loc->depart_name = $map['depart_name'];

                    // 職位 👇
                    $loc->post_name = $map['post_name'];

                    // 電話（只在有資料時覆蓋）
                    if ($map['tel'] !== '') {
                        $loc->tel_t8 = $map['tel'];
                    }
                }
                return $loc;
            });


            // ======================
            // 2️⃣ 取得工地資料
            // ======================
            function getWorksites($isBoga = false)
            {
                // 1️⃣ 先查主表
                $worksites = Wipwholestatus::select(
                    'wipwholestatus.id',
                    'wipwholestatus.contractno',
                    'wipwholestatus.facilityno',
                    'wipwholestatus.latitude',
                    'wipwholestatus.longitude',
                    'wipwholestatus.install_start_date',
                    'wipwholestatus.tryrun_end_date',
                    'wipwholestatus.address',
                    'wipwholestatus.facility_temp_no as facilitynum',
                    'wipwholestatus.warehouseid',
                    'acc.name as warehousename',
                    'wipwholestatus.custom as buildcompany',
                    'wi.installation_team',
                    'wt.tryrun_team',
                    'wipwholestatus.facility_transfer_date',
                    'wipwholestatus.actual_arrival_date'
                )
                    ->leftJoin('wipwholestatus_installteam as wi', function ($join) {
                        $join->on('wipwholestatus.id', '=', 'wi.wipwholestatus_id')
                            ->where('wi.status', 1);
                    })
                    ->leftJoin('wipwholestatus_tryrunteam as wt', function ($join) {
                        $join->on('wipwholestatus.id', '=', 'wt.wipwholestatus_id')
                            ->where('wt.status', 1);
                    })
                    ->leftJoin('account as acc', 'wipwholestatus.warehouseid', '=', 'acc.accountid')
                    ->where('wipwholestatus.status', 1)
                    ->where('wipwholestatus.real_arrival_date', '!=', '')
                    ->where('wipwholestatus.delivery_date', '')
                    ->when($isBoga, function ($q) {
                        $q->whereExists(function ($query) {
                            $query->select(DB::raw(1))
                                ->from('bonus_new_2023 as b')
                                ->whereColumn('b.contractno', 'wipwholestatus.contractno')
                                ->where('b.contract_type', '戰略客戶');
                        });
                    })
                    ->orderBy('wipwholestatus.contractno')
                    ->get();

                // 2️⃣ 收集所有 team IDs
                $allTeamIds = [];
                foreach ($worksites as $item) {
                    $ids1 = json_decode($item->installation_team, true);
                    $ids2 = json_decode($item->tryrun_team, true);

                    if (is_array($ids1)) $allTeamIds = array_merge($allTeamIds, $ids1);
                    if (is_array($ids2)) $allTeamIds = array_merge($allTeamIds, $ids2);
                }

                $allTeamIds = array_unique(array_filter($allTeamIds));

                // 3️⃣ 一次查所有 account 名稱
                $accounts = Account::whereIn('accountid', $allTeamIds)
                    ->pluck('name', 'accountid');

                // 4️⃣ 快速對應回每筆
                foreach ($worksites as $item) {
                    $installIds = json_decode($item->installation_team, true);
                    $tryrunIds = json_decode($item->tryrun_team, true);

                    $item->installation_team = collect($installIds)
                        ->filter()
                        ->map(fn($id) => [
                            'accountid' => $id,
                            'name' => $accounts[$id] ?? '',
                        ])->values();

                    $item->tryrun_team = collect($tryrunIds)
                        ->filter()
                        ->map(fn($id) => [
                            'accountid' => $id,
                            'name' => $accounts[$id] ?? '',
                        ])->values();
                }

                return $worksites;
            }
            $isBoga = $request->cookie('user') === 'boga';

            $worksites = [];
            $worksites = getWorksites($isBoga);

            return response()->json([
                'status' => 'success',
                'data' => $result_location_last,
                "worksites" => $worksites,
                'msg' => '成功'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
    }


    /**
     * 判斷部門權限
     */
    private function checkDepartT8($user_id)
    {
        $account = Account::where('accountid', $user_id)->first();

        if (!$account) return false;

        $role_t8 = (int)$account->role_t8;
        $allowed_roles = [36, 33, 64, 66, 67, 85, 88];

        return ($role_t8 < 19 || in_array($role_t8, $allowed_roles));
    }



    /**
     * 取得 T8 工事人員資料
     */
    private function getGonShiDataMember($user_id)
    {
        $query = ComPerson::select(
            'comPerson.PersonId',
            'personDetail.PersonName',
            'personDetail.Phone',
            'comPerson.DeptId',
            'comPerson.PostId',
            'role.PostName',
            'depart.DeptName'
        )
            ->leftJoin('comDepartment as depart', 'comPerson.DeptId', '=', 'depart.DeptId')
            ->leftJoin('comPost as role', 'comPerson.PostId', '=', 'role.PostId')
            ->leftJoin('comGroupPerson as personDetail', 'comPerson.PersonId', '=', 'personDetail.PersonId')
            ->where('comPerson.ServiceStatus', 20)
            ->whereNotNull('comPerson.DimissionDate')
            ->whereIn('comPerson.PersonTypeId', ['03', '04', '05', '08']);

        if ($user_id !== 'all') {
            $query->where('comPerson.PersonId', $user_id);
        } else {
            $query->orderBy('role.PostName'); // 這裡改成 join 的別名
        }

        return $query->get()->toArray();
    }
}
