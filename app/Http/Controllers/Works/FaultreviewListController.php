<?php
/*
    電梯及故障作業
    @author Eric
    @date 2025-10-21
*/

namespace App\Http\Controllers\Works;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use App\Enums\Area;
use App\Models\WMS\PositioningAbnormality;
use App\Models\T8\ComPerson;
use App\Models\User;
use Carbon\Carbon;
use App\Actions\Common\Users;
use App\Actions\Common\Table;

class FaultReviewListController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.6012.view',    only: ['index', 'data']),
        ];
    }

    //列表
    public function index()
    {
        // return view('pages.hr.worker_allowances.worker_allowances-index');
        return view("partials.table", [
            'title' => '電梯及故障作業',
            'stitle' => '電梯及故障作業',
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
        ]);
    }


    public function data(Request $request)
    {
        [$start, $end] = Table::getRange($request);

        $user =  Auth::user();
        $query = PositioningAbnormality::query();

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
                'account_id'     => $item->account_id,
                'depart_name'    => $item->depart_name,
                'name'           => $item->name,
                'positioning_abnormality_id' => $item->positioning_abnormality_id,
                // 格式化日期
                'search_date_md' => $item->search_date ? Carbon::parse($item->search_date)->format('m-d') : '',
                'update_time'    => $item->update_time ? Carbon::parse($item->update_time)->format('Y-m-d H:i:s') : '',
                'account_id'     => $item->account_id,
                'hasMorning'    => $item->hasMorning,
                'hasAfternoon'    => $item->hasAfternoon,
            ];
        });
        return response()->json($data);
    }
}
