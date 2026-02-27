<?php
/*
    人員定位異常儲存
    @author Eric
    @date 2025-10-20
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
use App\Models\WMS\PositioningAbnormality;
use App\Models\WMS\PositioningAbnormalityHistory;
use App\Models\T8\ComPerson;
use App\Models\User;
use Carbon\Carbon;
use App\Actions\Common\Users;
use App\Actions\Common\Table;

class FortificationPositioningAbnormalityController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.6012.view',    only: ['index', 'data']),
            new Middleware('permission:menu.6012.edit',    only: ['editAbnormality', 'updateAbnormality']),
        ];
    }

    //列表
    public function index()
    {
        // return view('pages.hr.worker_allowances.worker_allowances-index');
        return view("partials.table", [
            'title' => '工事人員異常定位-報表',
            'stitle' => '工事人員異常定位-報表',
            'main' => 'works',
            'sub' => 'fortification_positioning_abnormality_list',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            'date' => true,
            'dataType' => ['list' => '員工異常清單', 'detail' => '員工異常統計', 'summary' => '部門彙總'], // 資料類型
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

    public function data(Request $request)
    {
        [$start, $end] = Table::getRange($request);
        $user =  Auth::user();
        $user_id = $user->account_id;

        $query = PositioningAbnormality::query();
        $accountIds = [];
        $user = User::find($user->id);

        $userAreas = $user->areas;

        // 先把 area_no 整理成純陣列
        $areaNos = collect($userAreas)->pluck('area_no')->unique()->toArray();
        if (empty($areaNos)) {
            // 超管與高階主管：取所有工事人員（有公務手機）
            $accountIds = $this->getFortificationDataMember();
            $query->whereIn('account_id', $accountIds);
        } else if (
            $user->hasRole('工事部-經理') ||
            $user->hasRole('工事部-資深經理') ||
            $user->hasRole('工事部-工事組長') ||
            $user->hasRole('工務部-工事組長') ||
            $user->hasRole('營銷處-處長')
        ) {
            // 取得使用者所屬地區
            // 找出同區、同部門下屬人員
            $accountIds = User::whereHas('roles', function ($q) {
                $q->where(function ($q2) {
                    $q2->where('name', 'like', '工事部%')
                        ->orWhere('name', 'like', '工務部%');
                })
                    ->where('name', 'not like', '%經理%');
            })
                ->whereHas('areas', function ($q) use ($areaNos) {
                    $q->whereIn('area_no', $areaNos);
                })
                ->pluck('account_id')
                ->toArray();

            $query->whereIn('account_id', $accountIds);
        } else {
            // 其他使用者：僅可查看自己
            $query->where('account_id', $user_id);
        }

        // ==============================
        // 篩選條件：日期區間 + 上午/下午 = 0
        // ==============================
        $query->whereBetween('search_date', [$start . ' 00:00:00', $end . ' 23:59:59'])
            ->where(function ($q) {
                $q->where('hasMorning', 0)
                    ->orWhere('hasAfternoon', 0);
            })
            ->orderBy('depart_name')
            ->orderBy('account_id')
            ->orderBy('search_date');

        $data = $query->get()->map(function ($item) {
            return [
                'area'     => Area::txtShort(User::getAreaCodeByAccountId($item->account_id) ?? ''),
                'account_id'     => $item->account_id,
                'depart_name'    => $item->depart_name,
                'name'           => $item->name,
                'positioning_abnormality_id' => $item->positioning_abnormality_id,
                'search_date_md' => $item->search_date ? Carbon::parse($item->search_date)->format('m-d') : '',
                'update_time'    => $item->update_time ? Carbon::parse($item->update_time)->format('Y-m-d H:i:s') : '',
                'account_id'     => $item->account_id,
                'hasMorning'    => $item->hasMorning,
                'hasAfternoon'    => $item->hasAfternoon,
            ];
        });

        $data = $data->toArray();
        // 員工異常統計
        if ($request->get('type') === 'detail') {
            // 計算數量
            $data = collect($data)
                ->groupBy('account_id')
                ->map(function ($items) {
                    $first = $items->first();

                    $abnormalCount = 0;
                    $abnormalDates = [];

                    foreach ($items as $item) {
                        $date = $item['search_date_md'];

                        // 上午異常
                        if (isset($item['hasMorning']) && $item['hasMorning'] == 0) {
                            $abnormalCount++;
                            $abnormalDates[] = "{$date}(上午)";
                        }

                        // 下午異常
                        if (isset($item['hasAfternoon']) && $item['hasAfternoon'] == 0) {
                            $abnormalCount++;
                            $abnormalDates[] = "{$date}(下午)";
                        }
                    }

                    return [
                        'area'     => Area::txtShort(User::getAreaCodeByAccountId($first['account_id']) ?? ''),
                        'account_id' => $first['account_id'],
                        'name' => $first['name'],
                        'depart_name' => $first['depart_name'],
                        'count' => $abnormalCount,
                        'dates' => implode(' / ', $abnormalDates),
                    ];
                })
                // 🔹 先依部門、再依員工編號排序
                ->sortBy([
                    ['depart_name', 'asc'],
                    ['account_id', 'asc'],
                ])
                ->values()
                ->toArray();
        }
        // 部門彙總
        else if ($request->get('type') === 'summary') {
            $data = collect($data)
                ->groupBy('depart_name')
                ->map(function ($items, $depart) {

                    // ➤ 計算異常次數
                    $totalCount = 0;
                    foreach ($items as $item) {
                        if ($item['hasMorning'] == 0) $totalCount++;
                        if ($item['hasAfternoon'] == 0) $totalCount++;
                    }

                    return [
                        'depart_name' => $depart,
                        'staff_count' => $items->count(), // 員工數
                        'total_count' => $totalCount,     // 異常總次數
                    ];
                })
                ->values()
                ->toArray();
        }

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

    // 取得單筆異常定位資料
    private function getFormData($id)
    {
        return PositioningAbnormality::where('positioning_abnormality_id', $id)->firstOrFail();
    }


    // 編輯
    public function editAbnormality($id)
    {
        $data = $this->getFormData($id);
        return view('pages.works.fortification_positioning_abnormality.fortification_positioning_abnormality-edit', ['data' => $data]);
    }

    // 更新
    public function updateAbnormality(Request $request, $id)
    {
        $user = Auth::user();
        $accountId = $user->account_id;
        $now = Carbon::now();

        // 取得主表資料
        $record = PositioningAbnormality::findOrFail($id);

        // 使用者輸入的備註（可為 null）
        $note = $request->input('note');

        // 允許更新的欄位
        $fields = ['hasMorning', 'hasAfternoon'];

        foreach ($fields as $field) {
            if ($request->has($field)) {
                $oldValue = $record->$field;
                $newValue = $request->input($field);

                // 只有真的修改才寫 log
                if ((string)$oldValue !== (string)$newValue) {

                    // 更新主表欄位
                    $record->$field = $newValue;

                    // 寫入歷史紀錄
                    PositioningAbnormalityHistory::create([
                        'positioning_abnormality_id' => $record->positioning_abnormality_id,
                        'account_id' => $record->account_id,
                        'field_name' => $field,
                        'old_value' => $oldValue,
                        'new_value' => $newValue,
                        'changed_by' => $accountId,
                        'changed_at' => $now,
                        'note' => $note, // 備註欄位
                    ]);
                }
            }
        }

        // 儲存更新
        $record->save();

        return response()->json([
            'success' => true,
            'message' => '更新成功'
        ]);
    }
}
