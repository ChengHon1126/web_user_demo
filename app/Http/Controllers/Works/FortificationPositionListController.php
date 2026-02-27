<?php
/*
    工事人員定位報表
    @author Eric
    @date 2025-08-29
*/

namespace App\Http\Controllers\Works;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use App\Actions\Common\Flow;
use Illuminate\Support\Facades\Auth;
use App\Enums\Area;
use Illuminate\Support\Facades\DB;
use App\Models\WMS\LocationLast;
use App\Models\WMS\BusinessPhone;
use App\Models\WMS\PositioningAbnormality;
use App\Models\T8\ComPerson;
use App\Models\User;
use Carbon\Carbon;
use App\Actions\Common\Users;

class FortificationPositionListController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.6004.view',    only: ['index', 'data']),
            /* new Middleware('permission:menu.10003.create',  only: ['create', 'store']),
            new Middleware('permission:menu.10003.edit',    only: ['edit', 'update']),
            new Middleware('permission:menu.10003.delete',  only: ['destroy']), */
        ];
    }

    //列表
    public function index()
    {
        // return view('pages.hr.worker_allowances.worker_allowances-index');
        return view("partials.table", [
            'title' => '工事人員定位-報表',
            'stitle' => '工事人員定位-報表',
            'main' => 'works',
            'sub' => 'fortification_position_list',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
        ]);
    }

    //取得指定區域的工勘人員選項(未離職)
    public static function GetWarehouses($areaNo, $warehouseid = null)
    {
        $users = User::select('users.account_id', 'name')
            ->leftJoin('users_area as b', 'b.account_id', '=', 'users.account_id')
            ->leftJoin('t8_person as c', 'c.person_id', '=', 'users.account_id')
            ->where('users.is_warehouse', 1)
            ->where('b.area_no', $areaNo)
            ->whereNull('c.dimission_date')
            ->groupBy('users.account_id')
            ->get();

        // 處理舊資料補回選項
        if ($warehouseid) {
            $ids = is_array($warehouseid) ? $warehouseid : [$warehouseid];
            // 先找出目前 users 裡沒有的 id
            $missingIds = array_filter($ids, function ($id) use ($users) {
                return $id && !$users->contains('account_id', $id);
            });
            if ($missingIds) {
                // 一次查詢所有缺少的帳號
                $extras = User::select('users.account_id', 'name')
                    ->whereIn('users.account_id', $missingIds)
                    ->get();
                foreach ($extras as $extra) {
                    $users->push($extra);
                }
                // 若還有找不到的，補上空名
                $foundIds = $extras->pluck('account_id')->all();
                foreach ($missingIds as $id) {
                    if (!in_array($id, $foundIds)) {
                        $users->push((object)[
                            'account_id' => $id,
                            'name' => '(不存在)'
                        ]);
                    }
                }
            }
        }
        return $users;
    }
    public function data()
    {

        $user = Auth::user();
        $user_id = $user->account_id;
        $u_id = $user->id;

        $latestDate = PositioningAbnormality::max('search_date');

        $subQuery = PositioningAbnormality::select(
            'account_id',
            DB::raw('MAX(positioning_abnormality_id) as last_id')
        )
            ->where('search_date', $latestDate)
            ->groupBy('account_id');

        $query = LocationLast::query()
            ->select([
                'location_last.*',
                'bp.phone_number as tel',
                'bp.phone_number as business_phone',
                'dt.name as depart_name',
                'rt8.role_name as role_name',
                'pa.hasMorning',
                'pa.hasAfternoon',
                'pa.search_date',
                'pa.update_time as pa_update_time',
            ])
            ->leftJoin('business_phone as bp', 'location_last.account_id', '=', 'bp.accountid')
            ->leftJoin('account as a', 'location_last.account_id', '=', 'a.accountid')
            ->leftJoin('role_t8 as rt8', 'a.role_t8', '=', 'rt8.role_id')
            ->leftJoin('depart_t8 as dt', 'a.depart_t8', '=', 'dt.department_id')
            ->leftJoinSub($subQuery, 'pa_sub', function ($join) {
                $join->on('pa_sub.account_id', '=', 'location_last.account_id');
            })
            ->leftJoin('positioningabnormality as pa', 'pa.positioning_abnormality_id', '=', 'pa_sub.last_id')
            ->orderBy('location_last.upload_time', 'desc');

        $accountIds = [];
        $member = User::find($u_id)->allMemberAccountIds();

        $user = User::find($user->id);
        $userAreas = $user->areas;

        // 先把 area_no 整理成純陣列
        $areaNos = collect($userAreas)->pluck('area_no')->unique()->toArray();

        if (empty($areaNos)) {
            $accountIds = $this->getFortificationDataMember();
            $query->whereIn('location_last.account_id', $accountIds);
        } else if ($user->hasRole('工事部-資深經理') || $user->hasRole('工事部-經理') || $user->hasRole('工事部-工事組長') || $user->hasRole('工務部-工事組長') || $user->hasRole('營銷處-處長') || $user->hasRole('區域工事經理') || $user->hasRole('工事助理')) {
            // 取得跟人員的地區權限
            // 找出符合角色+地區的人員 account_id
            $accountIds = User::whereHas('roles', function ($q) {
                $q->where('name', 'like', '工事部%')
                    ->orWhere('name', 'like', '工務部%')
                    ->where('name', 'not like', '%經理%'); // 排除經理;
            })
                ->whereHas('areas', function ($q) use ($areaNos) {
                    $q->whereIn('area_no', $areaNos);
                })
                ->pluck('account_id');

            // 合併 $member（假設 $member 也是陣列或 Collection）
            $accountIds = $accountIds->concat(collect($member))->unique()->toArray();

            // 套用到查詢
            $query->whereIn('location_last.account_id', $accountIds);
        } else if (count($member) > 0) {
            // 直屬上司
            // 判斷 $member 是否有資料
            $accountIds = array_merge($accountIds, $member);
            $query->whereIn('location_last.account_id', $accountIds);
        } else {
            // 非超級管理員，只看自己
            $query->where('location_last.account_id', $user_id);
        }

        // 使否支援顯示log
        // $isSupportLog = $user->hasRole('超級管理員');
        // 反正沒有位置，只有時間給看
        $isSupportLog = true;



        $data = $query->get()->map(function ($item) use ($isSupportLog) {
            $now = Carbon::now();
            $item->isSupportLog = $isSupportLog;

            // 先取區域代碼（可能是 null）
            $areaNo = User::getAreaCodeByAccountId($item->account_id);

            // 防呆：沒有區域 → 短標籤為空字串
            $item->area = !empty($areaNo)
                ? Area::txtShort($areaNo)
                : '';

            // 現在時間 (A)
            $item->current_time = $now->format('Y-m-d H:i:s');

            // 離線時間 (A-B) → 顯示 0小時0分鐘
            if ($item->upload_time) {
                $upload = Carbon::parse($item->upload_time);
                $diffInMinutes = $upload->diffInMinutes($now);
                $hours = floor($diffInMinutes / 60);
                $minutes = $diffInMinutes % 60;
                $item->offline_time = "{$hours}小時{$minutes}分鐘";
            } else {
                $item->offline_time = "0小時0分鐘";
            }

            // search_date 只顯示月-日
            $item->search_date_md = $item->search_date
                ? Carbon::parse($item->search_date)->format('m-d')
                : '';

            return $item;
        });

        return response()->json($data);
    }


    /**
     * 取得工事人員資料 (直接回傳 PersonId 陣列)
     */
    private function getFortificationDataMember()
    {
        $members = ComPerson::from('comPerson as person')
            ->select('person.PersonId')
            ->leftJoin('comDepartment as depart', 'person.DeptId', '=', 'depart.DeptId')
            ->leftJoin('comPost as role', 'person.PostId', '=', 'role.PostId')
            ->leftJoin('comGroupPerson as personDetail', 'person.PersonId', '=', 'personDetail.PersonId')
            ->where('person.ServiceStatus', 20)
            ->whereNotNull('person.DimissionDate')
            ->whereIn('person.PersonTypeId', ['03', '04', '05', '08'])
            ->orderBy('role.PostName')
            ->get();
        // 取 PersonId
        return  $members->pluck('PersonId')->toArray();
    }
}
