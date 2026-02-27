<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EquipmentSoftwareType;
use App\Models\EquipmentType;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class EquipmentSoftwareTypeController extends Controller implements HasMiddleware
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
            'title' => '軟體類別',
            'main' => 'admin',
            'sub' => 'equipment_software_type',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            'create' => '新增軟體類別',
            'toolbars' => 'pages/admin/equipment/toolbar',
        ]);
    }

    /**
     * Tabulator AJAX 資料
     */
    public function data(Request $request)
    {
        $data = EquipmentSoftwareType::with('creator:id,name')->orderBy('id','desc')->get()->map(function($item) {
            return [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'remarks' => $item->remarks,
                'created_id' => $item->creator ? $item->creator->id : '',
                'created_by' => $item->creator ? $item->creator->name : '',
                'created_at' => $item->created_at ? $item->created_at->format('Y-m-d H:i') : '',
            ];
        });
        return response()->json($data);
    }

    public function create()
    {
        return view('pages.admin.equipment.software.types.create', [
            'isEdit' => false,
        ]);
    }

    public function edit(EquipmentSoftwareType $type)
    {
        return view('pages.admin.equipment.software.types.create', [
            'isEdit' => true,
            'data' => $type,
        ]);
    }
    /**
     * 新增類型
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:wms.equipment_software_type',
            'name' => 'required|string|max:100',
            'remarks' => 'nullable|string',
        ]);

        EquipmentSoftwareType::create($validated);

        return response()->json([
            'success' => true,
            'message' => '類型新增成功',
        ]);
    }

    /**
     * 更新類型
     */
    public function update(Request $request, EquipmentSoftwareType $type)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:wms.equipment_software_type,code,' . $type->id,
            'name' => 'required|string|max:100',
            'remarks' => 'nullable|string',
        ]);

        $type->update($validated);

        return response()->json([
            'success' => true,
            'message' => '類型更新成功',
        ]);
    }

    /**
     * 刪除類型
     */
    public function destroy(EquipmentSoftwareType $type)
    {
        $type->delete();

        return response()->json([
            'success' => true,
            'message' => '類型刪除成功',
        ]);
    }

    /**
     * 取得下拉選單選項
     */
    public function getOptions()
    {
        $types = EquipmentSoftwareType::select('id', 'code', 'name')->get();

        return response()->json($types);
    }

}
