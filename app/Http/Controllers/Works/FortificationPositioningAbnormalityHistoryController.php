<?php
/*
    工事人員定位異常報表修改記錄 Controller
    @author Eric
    @date 2025-11-18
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
use App\Models\WMS\PositioningAbnormalityHistory;
use App\Models\T8\ComPerson;
use App\Models\User;
use Carbon\Carbon;
use App\Actions\Common\Users;
use App\Actions\Common\Table;

class FortificationPositioningAbnormalityHistoryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.6013.view',    only: ['index', 'data']),
        ];
    }

    //列表
    public function index()
    {
        return view("partials.table", [
            'title' => '工事人員異常定位-修改紀錄',
            'stitle' => '工事人員異常定位-修改紀錄',
            'main' => 'works',
            'sub' => 'fortification_positioning_abnormality_list_history',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            'date' => true,
        ]);
    }


    public function data(Request $request)
    {
        [$start, $end] = Table::getRange($request);

        $user = Auth::user();
        $user_id = $user->account_id;

        $query = PositioningAbnormalityHistory::query()->with('user');

        $query = PositioningAbnormalityHistory::query()
            ->with([
                'user',
                'changedByUser',
                'positioningAbnormality' // 🔥 關鍵
            ]);

        $user = User::find($user->id);

        $userAreas = $user->areas;

        // 先把 area_no 整理成純陣列
        $areaNos = collect($userAreas)->pluck('area_no')->unique()->toArray();

        if (empty($areaNos)) {
            // 🔹 沒有任何區域 → 取所有工事人員
            $accountIds = $this->getFortificationDataMember();
            $query->whereIn('account_id', $accountIds);
        } elseif (
            $user->hasRole('工事部-經理') ||
            $user->hasRole('工事部-資深經理') ||
            $user->hasRole('工事部-工事組長') ||
            $user->hasRole('工務部-工事組長') ||
            $user->hasRole('營銷處-處長')
        ) {
            // 🔹 主管角色 → 依照所屬區域找人
            $accountIds = User::whereHas('areas', function ($q) use ($areaNos) {
                $q->whereIn('area_no', $areaNos);
            })
                ->pluck('account_id')
                ->toArray();

            $query->whereIn('account_id', $accountIds);
        } else {

            // 🔹 一般使用者 → 只能查自己
            $query->where('changed_by', $user_id);
        }

        // 日期區間
        $query->whereBetween('changed_at', [
            $start . ' 00:00:00',
            $end . ' 23:59:59'
        ]);

        // 排序
        $query->orderBy('changed_at', 'desc');

        // ==============================
        // 基本查詢結果
        // ==============================
        $data = $query->get()->map(function ($item) {
            return [
                'id' => $item->id,
                'positioning_abnormality_id' => $item->positioning_abnormality_id,
                'account_id' => $item->account_id,
                'name' => $item->user->name ?? '', // 員工姓名
                'field_name' => $item->field_name,
                'old_value' => $item->old_value,
                'new_value' => $item->new_value,
                'note' => $item->note,
                'changed_by' => ($item->changedByUser->name ?? ''), // 修改者姓名
                'changed_at' => Carbon::parse($item->changed_at)->format('Y-m-d H:i:s'),
                'search_date' => optional($item->positioningAbnormality)->search_date
                    ? Carbon::parse($item->positioningAbnormality->search_date)->format('Y-m-d')
                    : '',
            ];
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
