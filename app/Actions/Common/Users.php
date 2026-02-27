<?php

namespace App\Actions\Common;

use App\Models\T8Person;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Models\WMS\Account;

class Users
{
    public static function AccountIdToName($accountId)
    {
        if (empty($accountId)) {
            return '';
        }

        $name = Account::where('accountid', $accountId)->value('name');

        // 若沒查到可回傳 "(不存在)" 或空字串，看需求
        return $name ?: '(不存在)';
    }

    //取得user id陣列取得名字字串
    public static function UserArrayToNameString($userIds)
    {
        if (empty($userIds)) {
            return '';
        }
        $users = User::select('id', 'name')
            ->whereIn('id', $userIds)
            ->get();
        //ddd($users->pluck('name')->join(','));
        return $users->pluck('name')->join(',');
    }

    //取得user id陣列取得名字字串
    public static function AccountIdToNameAndAccountId($accountId)
    {
        if (empty($accountId)) {
            return '';
        }
        $name = User::where('account_id', $accountId)
            ->value('name');
        return $name ? $name . " ($accountId)" : $accountId;
    }

    //取得入力人員
    public static function GetCreator($contractno)
    {
        //從T8'專案'取得入力人員
        $dbT8 = DB::connection('t8_online');
        $comProject = $dbT8->table('comProject as a')
            ->select('a.ProjectId', 'b.UserId', 'b.Username', 'a.CreateTime')
            ->leftJoin('capMembership as b', 'a.CreatorId', '=', 'b.UserId')
            ->where('a.ProjectId', $contractno)
            ->first();
        if (!$comProject) {
            return null; // 或回傳預設值
        }
        $comProject->CreateTime = formatT8Date($comProject->CreateTime);
        return $comProject;
    }

    //取得指定區域的工勘人員選項(未離職)
    public static function GetWarehouses($areaNo = null, $warehouseid = null)
    {
        $users = User::select('users.account_id', 'name', 'b.area_no')
            ->leftJoin('users_area as b', 'b.account_id', '=', 'users.account_id')
            ->leftJoin('t8_person as c', 'c.person_id', '=', 'users.account_id')
            ->where('users.is_warehouse', 1)
            ->whereNull('c.dimission_date');
        if ($areaNo) {
            $users = $users->where('b.area_no', $areaNo);
        }

        $users = $users->groupBy('users.account_id', 'b.area_no')->get();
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

    //取得指定區域的工事人員選項(未離職)
    public static function GetFortification($areaNo, $warehouseid = null)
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

    //取得大日程工事組長(工進人員)
    public static function GetSurveyorId($wip_id)
    {
        $dbWMS = DB::connection('wms_old');
        $wip = $dbWMS->table('whipwholestatus_site_surveyor')
            ->select('site_surveyor')
            ->where('status', 1)
            ->where('wipwholestatus_id', $wip_id)
            ->orderByDesc('create_at')
            ->first();
        return $wip ? $wip->site_surveyor : null;
    }

    //取得指定區域的工事組長(工進人員)選項(未離職)
    public static function GetSurveyors($areaNo, $warehouseid = null)
    {
        $users = User::select('users.account_id', 'name')
            ->leftJoin('users_area as b', 'b.account_id', '=', 'users.account_id')
            ->leftJoin('t8_person as c', 'c.person_id', '=', 'users.account_id')
            ->where('users.is_surveyor', 1)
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
    // 抓T8契約人員
    public static function getPerson($area = [])
    {
        $query = User::active()->whereHas('person.department', function ($q) {
            $q->where('dept_name', 'like', '%契約部%');
        })
            ->join('users_area as ua', 'ua.account_id', '=', 'users.account_id')
            ->join('area as a', 'ua.area_no', '=', 'a.area_no')
            ->select('users.*', 'ua.area_no', 'a.area_short');
        // 新增用 area 判斷要抓該區契約人員
        if ($area) {
            $query->whereIn('ua.area_no', $area);
        }

        $users = $query->get()->groupBy('area_short');
        return $users;
    }
    // 抓T8保養人員
    public static function getMaintPerson($area = [])
    {
        $query = User::active()
            ->join('users_area as ua', 'ua.account_id', '=', 'users.account_id')
            ->join('area as a', 'ua.area_no', '=', 'a.area_no')
            ->select('users.*', 'ua.area_no', 'a.area_short')
            ->where('is_maintenance', 1);
        // 新增用 area 判斷要抓該區契約人員
        if ($area) {
            $query->whereIn('ua.area_no', $area);
        }

        $users = $query->get()->groupBy('area_short');
        return $users;
    }
}
