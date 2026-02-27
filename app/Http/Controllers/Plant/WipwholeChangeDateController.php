<?php
/*
    作番大日程
    @author Zeke
    @date 2025-07-20
*/

namespace App\Http\Controllers\Plant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\URL;
use Vinkla\Hashids\Facades\Hashids;
use Spatie\Permission\Models\Role;
use App\Enums\WipwholeEnum;
use App\Enums\Area;
use App\Actions\Common\Table;
use App\Actions\Common\OldWms;
use App\Actions\Common\Users;
use App\Actions\Common\Wipwhole;
use App\Actions\Common\Bpm;
use App\Models\WMS\Wipwholestatus;
use App\Models\Files;
use App\Models\User;
use App\Exports\TableExport;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\WMS\Schedule;

class WipwholeChangeDateController extends Controller implements HasMiddleware
{

    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.5001.view',    only: ['index']),
            new Middleware('permission:menu.5001.create',  only: ['create', 'store']),
            new Middleware('permission:menu.5001.edit',    only: ['edit', 'update']),
            new Middleware('permission:menu.5001.delete',  only: ['destroy']),
        ];
    }

    //列表
    public function index()
    {
        return view("partials.table", [
            'title' => '批次更改出貨日', //
            'main' => 'plant',
            'sub' => 'wipwhole_change_date',
            'filter' => ['header','excel'],
            'date' => true,//日期
            'dataType' => ['A'=>'新梯', 'All'=>'全部', 'B'=>'汰改'],//資料類型
            'border' => true,//邊框
            'strip' => true,//斑馬紋
            'ht2' => true,//兩行
        ]);
    }

    //列表資料
    public function data(Request $request)
    {
        [$start, $end] = Table::getRange($request);
        $excel = $request->input('excel', 0);
        $field = $request->input('field', 'real_contract_arrival_date'); //預計出貨日(到工地)
        if ($field === 'contract_date') {
            $field = 'k.created_at';
        }elseif ($field === 'production_notice_date') {
            $field = 'g.created_at';
        }
        return view('pages.plant.wipwhole.wipwhole-edit', $data);
    }
}