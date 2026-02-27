<?php

namespace App\Http\Controllers\basic;

use App\Http\Controllers\Controller;
use App\Models\Changes;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Unit;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class WarehouseController extends Controller implements HasMiddleware
{
    public const MENU_CODE = 'menu.2004.';

    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:' . self::MENU_CODE . 'view',    only: ['index']),
        ];
    }

    //列表
    public function index()
    {
        return view("partials.table", [
            'title' => '倉庫管理',
            'stitle' => '倉庫管理',
            'main' => 'basic',
            'sub' => 'warehouse',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            'ht2' => true, //兩行
            'toolbars' => 'pages/basic/warehouse/toolbar',
        ]);
    }

    //列表資料
    public function data(Request $request)
    {
        $data = Warehouse::withTrashed()->get();
        return response()->json($data);
    }
    public function create($id = null)
    {
        $data = null;
        $isEdit = false;
        $categories = ProductCategory::where('is_active', 1)->get();
        $units = Unit::where('is_active', 1)->get();

        if ($id) {
            $data = Product::withTrashed()->findOrFail($id);
            $isEdit = true;
        }

        return view('pages.basic.warehouse.create', [
            'isEdit' => $isEdit,
            'data'   => $data,
            'categories' => $categories,
            'units' => $units,
        ]);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'name'    => 'required|string|max:100',
            'address' => 'nullable|string|max:255',
        ]);
        $id = $request->input('fid');
        try {
            if ($id) {
                // 只允許改 is_active，不允許改 code 和 name
                Warehouse::where('id', $id)->update([
                    'is_active' => $request->is_active,
                ]);
                return response()->json(['success' => true, 'message' => '更新成功'], 200);
            }
            // 1. 先檢查重複
            $exists = Warehouse::withTrashed()
                ->where('name', $request->name)
                ->where('is_active', 1)
                ->first();
            if ($exists) {
                if ($exists->deleted_at) {
                    return response()->json(['message' => '此產品已被停用，請聯絡管理員'], 422);
                }
                return response()->json(['message' => '此產品名稱已存在'], 422);
            }
            // 自動產生編號
            $latest = Warehouse::withTrashed()
                ->where('code', 'like', 'WH%')
                ->orderByRaw('CAST(SUBSTRING(code, 3) AS UNSIGNED) DESC')
                ->first();

            $number = $latest ? intval(substr($latest->code, 2)) + 1 : 1;
            $code = 'WH' . str_pad($number, 4, '0', STR_PAD_LEFT);

            // 確保編號不重複
            while (Warehouse::withTrashed()->where('code', $code)->exists()) {
                $number++;
                $code = 'WH' . str_pad($number, 4, '0', STR_PAD_LEFT);
            }
            // ddd($code);
            $validatedData['code'] = $code;
            Warehouse::create($validatedData);

            return response()->json(['success' => true, 'message' => '新增成功', 'code' => $request->code], 201);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => '操作失敗: ' . $e->getMessage()], 500);
        }
    }
}
