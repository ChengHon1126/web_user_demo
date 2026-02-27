<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EquipmentType;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class EquipmentTypeController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.1011.view',    only: ['index', 'data']),
            new Middleware('permission:menu.1011.create',  only: ['create', 'store']),
            new Middleware('permission:menu.1011.edit',    only: ['edit', 'update']),
            new Middleware('permission:menu.1011.delete',  only: ['destroy']),
        ];
    }
    /**
     * 列表頁面
     */
    public function index()
    {
        return view("partials.table", [
            'title' => '資訊設備類別',
            'main' => 'admin',
            'sub' => 'equipment_type',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            'create' => '新增設備類別',
            'toolbars' => 'pages/admin/equipment/toolbar',
        ]);
    }

    /**
     * Tabulator AJAX 資料
     */
    public function data(Request $request)
    {
        $data = EquipmentType::with('equipments','creator:id,name')->orderBy('id','desc')->get()->map(function($item) {
            return [
                'id' => $item->id,
                'is_active'  => $item->is_active,
                'category' => EquipmentType::getCategoryLabel($item->category),
                'code' => $item->code,
                'name' => $item->name,
                'description' => $item->description,
                'equipments' => $item->equipments->count(),
                'created_id' => $item->creator ? $item->creator->id : '',
                'created_by' => $item->creator ? $item->creator->name : '',
                'created_at' => $item->created_at ? $item->created_at->format('Y-m-d H:i') : '',
            ];
        });
        return response()->json($data);
    }

    public function create()
    {
        return view('pages.admin.equipment.types.create', [
            'isEdit' => false,
            'categories' => EquipmentType::getCategoryOptions(),
        ]);
    }

    public function edit(EquipmentType $type)
    {
        return view('pages.admin.equipment.types.create', [
            'isEdit' => true,
            'data' => $type,
            'categories' => EquipmentType::getCategoryOptions(),
        ]);
    }
    /**
     * 新增類型
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:wms.equipment_types',
            'name' => 'required|string|max:100',
            'category' => 'required|in:computer,peripheral,mobile,network,server,storage,other',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        EquipmentType::create($validated);

        return response()->json([
            'success' => true,
            'message' => '設備類型新增成功',
        ]);
    }

    /**
     * 更新類型
     */
    public function update(Request $request, EquipmentType $type)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:wms.equipment_types,code,' . $type->id,
            'name' => 'required|string|max:100',
            'category' => 'required|in:computer,peripheral,mobile,network,server,storage,other',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $type->update($validated);

        return response()->json([
            'success' => true,
            'message' => '設備類型更新成功',
        ]);
    }

    /**
     * 刪除類型
     */
    public function destroy(EquipmentType $type)
    {
        if ($type->equipments()->exists()) {
            return response()->json([
                'success' => false,
                'message' => '此類型下有設備,無法刪除',
            ], 400);
        }

        $type->delete();

        return response()->json([
            'success' => true,
            'message' => '設備類型刪除成功',
        ]);
    }

    /**
     * 取得下拉選單選項
     */
    public function getOptions()
    {
        $types = EquipmentType::active()
            ->select('id', 'code', 'name', 'category')
            ->get();

        return response()->json($types);
    }


    /**
     * 取得下一個可用的類別代碼 (AJAX)
     */
    public function getNextCode(Request $request)
    {
        $category = $request->input('category');

        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => '請選擇類別分類',
            ], 400);
        }

        $code = EquipmentType::generateNextCode($category);

        if (!$code) {
            return response()->json([
                'success' => false,
                'message' => '無效的類別分類',
            ], 400);
        }

        return response()->json([
            'success' => true,
            'code' => $code,
            'prefix' => EquipmentType::getCategoryPrefix($category),
            'label' => EquipmentType::getCategoryLabel($category),
        ]);
    }
}
