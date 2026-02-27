<?php

namespace App\Http\Controllers\basic;

use App\Http\Controllers\Controller;
use App\Models\Changes;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class UnitController extends Controller implements HasMiddleware
{
    public const MENU_CODE = 'menu.2002.';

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
            'title' => '基本單位管理',
            'stitle' => '基本單位管理',
            'main' => 'basic',
            'sub' => 'unit',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            'toolbars' => 'pages/basic/unit/toolbar',
        ]);
    }

    //列表資料
    public function data(Request $request)
    {
        $data = Unit::withTrashed()->get();
        return response()->json($data);
    }
    public function create($id = null)
    {
        $data = null;
        $isEdit = false;

        if ($id) {
            $data = Unit::withTrashed()->findOrFail($id);
            $isEdit = true;
        }

        return view('pages.basic.unit.create', [
            'isEdit' => $isEdit,
            'data'   => $data,
        ]);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'code'    => 'nullable|string|max:20',
            'name'    => 'required|string|max:100',
        ]);
        // ddd('123');
        $id = $request->input('fid');
        if ($id) {
            // 只允許改 is_active，不允許改 code 和 name
            Unit::where('id', $id)->update([
                'is_active' => $request->is_active,
            ]);
            return response()->json(['success' => true, 'message' => '更新成功'], 200);
        }
        // 1. 先檢查重複
        $exists = Unit::withTrashed()
            ->where('name', $request->name)
            ->where('is_active', 1)
            ->first();

        if ($exists) {
            if ($exists->deleted_at) {
                return response()->json(['message' => '此基本單位已被停用，請聯絡管理員'], 422);
            }
            return response()->json(['message' => '此基本單位名稱已存在'], 422);
        }
        Unit::create($validatedData);

        return response()->json(['success' => true, 'message' => '新增成功', 'code' => $request->code], 201);
    }
}
