<?php
/*
    工事人員定位紀錄
    @author Eric
    @date 2025-09-22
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
use App\Models\WMS\LocationLog;
use App\Models\T8\ComPerson;
use App\Models\User;
use Carbon\Carbon;
use App\Actions\Common\Users;
use App\Actions\Common\Table;

class FortificationPositionRecordListController extends Controller implements HasMiddleware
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
    public function index($account_id)
    {
        // $permissions = Auth::user()->getAllPermissions()->pluck('name')->toArray();
        // ddd($permissions);
        // exit;

        $user = Auth::user();

        // 如果是超級管理員，不判斷權限
        if (!$user->hasRole('超級管理員')) {
            if ($user->hasAllPermissions(['menu.6004.view'])) {
                // 有權限
                // ddd('有權限');
            } else {
                ddd('無權限');
                exit;
            }
        }

        return view("partials.table", [
            'title' => '工事人員定位-紀錄',
            'stitle' => '工事人員定位-紀錄',
            'main' => 'works',
            'sub' => 'fortification_position_record_list',
            'type' => 'list',
            'filter' => ['excel', 'header',],
            'date' => true,
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            'data' => [
                'account_id' => $account_id
            ],
        ]);
    }

    public function data($accountId, Request $request)
    {
        [$start, $end] = Table::getRange($request);
        $startAt = Carbon::parse($start)->startOfDay();
        $endAt   = Carbon::parse($end)->endOfDay();
        // // 驗證傳入 id
        // ddd($accountId);
        // $userProfile = User::findFullProfile(204); // M0192
        // $userProfile = User::findFullProfile(602); // M0469

        $userProfile = User::findFullProfileByAccountId($accountId);

        if (!$userProfile) {
            ddd("找不到資料");
            exit;
        }

        $account_id = $userProfile['account_id'];

        $data = LocationLog::where('account_id', 'like', $account_id)
            ->whereBetween('upload_time', [$startAt, $endAt])
            ->orderBy('upload_time', 'desc')
            ->get();

        $checkinText = [
            0 => '定位',
            1 => '到場',
            2 => '離站',
            3 => 'GPS登入',
            4 => 'GPS登出',
            5 => '斷線',
        ];

        $updateTypeText = [
            0 => '原版APP',
            1 => '新版APP',
        ];

        $formatted = $data->map(function ($item) use ($userProfile, $checkinText, $updateTypeText) {
            return [
                'account_id'        => $userProfile['account_id'],
                'name'              => $userProfile['name'],
                'department'        => $userProfile['department'],
                'areas'             => $userProfile['areas'],
                'roles'             => $userProfile['roles'],
                // 'latitude'          => $item->latitude,
                // 'longitude'         => $item->longitude,
                'pid'               => $item->pid,
                'checkin_text'      => $checkinText[$item->checkin] ?? '未知',
                'checkin'    => $item->checkin,
                'upload_time'       => $item->upload_time,
                'update_type_text'  => $updateTypeText[$item->update_type] ?? '未知',
                'address'      => $item->address ?? '',
            ];
        })->toArray();

        return response()->json($formatted);
    }
}
