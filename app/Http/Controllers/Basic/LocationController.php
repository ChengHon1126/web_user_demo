<?php

namespace App\Http\Controllers\basic;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Location;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class LocationController extends Controller implements HasMiddleware
{
    public const MENU_CODE = 'menu.2006.';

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
            'title' => '地區主檔',
            'stitle' => '地區主檔',
            'main' => 'basic',
            'sub' => 'location',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            'ht2' => true, //兩行
            'toolbars' => 'pages/basic/location/toolbar',
        ]);
    }

    //列表資料
    public function data(Request $request)
    {
        $data = Location::with([
                'warehouse:id,name',
            ])->withTrashed()->get();
        return response()->json($data);
    }
    public function create($id = null)
    {
        $data = null;
        $isEdit = false;
        $warehouses = Warehouse::where('is_active', 1)->get();
        if ($id) {
            $data = Location::with([
                'warehouse:id,name',
            ])->withTrashed()->findOrFail($id);
            $isEdit = true;
        }

        return view('pages.basic.location.create', [
            'isEdit' => $isEdit,
            'data'   => $data,
            'warehouses' => $warehouses,
        ]);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'warehouse_id'    => 'required|integer|exists:warehouses,id',
            'name' => 'required|string|max:100',
            'code' => 'nullable|string|max:100',
        ]);
        $id = $request->input('fid');
        try {
            if ($id) {
                // 只允許改 is_active，不允許改 code 和 name
                Location::where('id', $id)->update([
                    'is_active' => $request->is_active,
                ]);
                return response()->json(['success' => true, 'message' => '更新成功'], 200);
            }
            // 1. 先檢查重複
            $exists = Location::withTrashed()
                ->where('name', $request->name)
                ->where('is_active', 1)
                ->first();
            if ($exists) {
                if ($exists->deleted_at) {
                    return response()->json(['message' => '此地區已被停用，請聯絡管理員'], 422);
                }
                return response()->json(['message' => '此地區名稱已存在'], 422);
            }
            Location::create($validatedData);

            return response()->json(['success' => true, 'message' => '新增成功', 'code' => $request->code], 201);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => '操作失敗: ' . $e->getMessage()], 500);
        }
    }
}
