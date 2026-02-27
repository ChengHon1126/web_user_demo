<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Customer;
use App\Http\Controllers\Controller;
use App\Models\BonusVersion;
use App\Models\ContractType;
use App\Models\CustomerType;
use App\Models\ElevatorType;
use App\Models\NewBonusRules;
use Illuminate\Http\Request;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class NewBonusController extends Controller implements HasMiddleware
{
    //
    const MENU_CODE = 'menu.1010.';

    public static function middleware(): array
    {
        return [
            new Middleware('permission:' . self::MENU_CODE . 'view',    only: ['index']),
        ];
    }

    public function index()
    {
        return view("partials.table", [
            'title' => '新梯獎金基本檔',
            'stitle' => '新梯獎金基本檔',
            'main' => 'admin',
            'sub' => 'new_bonus',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            // 'date' => true,
            'toolbars' => 'pages/admin/new_bonus/toolbar',
            'dataType' => [
                'All' => '全部',
                'A' => '啟用',
                'B' => '停用',
            ], //資料類型
        ]);
    }
    function data(Request $request)
    {
        $type = $request->input('type', 'All');
        $query = NewBonusRules::with(['bonusVersion', 'contractType', 'elevatorType', 'customerType']);
        if ($type == 'A') {
            $query->where('is_active', true);
        }
        if ($type == 'B') {
            $query->where('is_active', false);
        }
        $datas = $query->get();

        $datas->each(function ($item) {
            $item->is_active_name = $item->is_active ? '啟用' : '停用';
            $item->discount_max = $item->discount_max * 100;
            $item->discount_min = $item->discount_min * 100;
            $item->bonus_rate_p = round($item->bonus_rate * 100, 3); // 避免 4.1000000000000005
        });
        return response()->json($datas);
    }

    function create()
    {
        $version = BonusVersion::getActiveVersion()->orderBy('id', 'desc')->get(); // 版本類型
        $customer_type = CustomerType::all(); // 客戶類型
        $contract_type = ContractType::all(); // 合約類型
        $elevator_type = ElevatorType::all(); // 電梯類型

        // ddd($version);
        return view('pages.admin.new_bonus.create', [
            'title' => '新增新梯獎金基本檔',
            'version' => $version,
            'customer_type' => $customer_type,
            'contract_type' => $contract_type,
            'elevator_type' => $elevator_type
        ]);
    }

    function store(Request $request)
    {
        $data = $request->all();
        // ddd($data);
        $isIt = NewBonusRules::where('bonus_version_id', $data['bonus_version_id'])
            ->where('contract_type_id', $data['contract_type_id'])
            ->where('elevator_type_id', $data['elevator_type_id'])
            ->where('customer_type_id', $data['customer_type_id'])
            ->where('discount_min', $data['discount_min'] / 100)
            ->where('discount_max', $data['discount_max'] / 100)
            ->get(); // 刪除相同條件的舊資料
        if ($isIt->count() > 0) {
            return response([
                'success' => false,
                'message' => '已存在相同條件的獎金規則，請確認後再新增',
            ]);
        }
        $new_bonus_rule = NewBonusRules::create([
            'bonus_version_id' => $data['bonus_version_id'],
            'contract_type_id' => $data['contract_type_id'],
            'elevator_type_id' => $data['elevator_type_id'],
            'customer_type_id' => $data['customer_type_id'],
            'discount_min' => $data['discount_min'] / 100, // 存成小數
            'discount_max' => $data['discount_max'] / 100, // 存成小數
            'bonus_rate' => $data['bonus_rate'] / 100,
            'bonus_multiplier' => 1,
            'is_active' => isset($data['is_active']) ? true : false,
        ]);

        return response([
            'success' => true,
            'message' => '新增成功',
        ]);
    }
}
