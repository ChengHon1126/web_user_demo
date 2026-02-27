<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EquipmentSoftware;
use App\Models\EquipmentSoftwareType;
use App\Models\EquipmentType;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Validator;

class EquipmentSoftwareController extends Controller implements HasMiddleware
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
            'title' => '軟體清單',
            'main' => 'admin',
            'sub' => 'equipment_software',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            'create' => '新增軟體',
            'toolbars' => 'pages/admin/equipment/toolbar',
        ]);
    }

    /**
     * Tabulator AJAX 資料
     */
    public function data(Request $request)
    {
        $data = EquipmentSoftware::with('equipmentSoftwareType','creator:id,name')->orderBy('id','desc')->get()->map(function($item) {
            return [
                'id' => $item->id,
                'is_active'  => $item->is_active,
                'software_types' => $item->equipmentSoftwareType,
                'serial_number' => $item->serial_number,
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
        $softwareTypes = EquipmentSoftwareType::all()->pluck('name', 'id');
        return view('pages.admin.equipment.software.create', [
            'softwareTypes' => $softwareTypes,
            'isEdit' => false,
        ]);
    }

    public function edit(EquipmentSoftware $software)
    {
        $softwareTypes = EquipmentSoftwareType::all()->pluck('name', 'id');
        return view('pages.admin.equipment.software.create', [
            'isEdit' => true,
            'softwareTypes' => $softwareTypes,
            'data' => $software,
        ]);
    }
    /**
     * 新增
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'equipment_software_type_id' => 'required|exists:equipment_software_type,id',
            'serial_number' => 'required|string|max:255|unique:wms.equipment_software',
            'remarks' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        EquipmentSoftware::create($validator->validated());

        return response()->json([
            'success' => true,
            'message' => '軟體新增成功',
        ]);
    }

    /**
     * 更新
     */
    public function update(Request $request, EquipmentSoftware $software)
    {
        $validator = Validator::make($request->all(), [
            'equipment_software_type_id' => 'required|exists:equipment_software_type,id',
            'serial_number' => 'required|string|max:255|unique:wms.equipment_software',
            'remarks' => 'nullable|string',
            'is_active' => 'boolean',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }
        $software->update($validator->validated());

        return response()->json([
            'success' => true,
            'message' => '軟體更新成功',
        ]);
    }

    /**
     * 刪除
     */
    public function destroy(EquipmentSoftware $software)
    {
        $software->delete();

        return response()->json([
            'success' => true,
            'message' => '軟體刪除成功',
        ]);
    }

    //檢查單據編號是否存在
    public function check()
    {
        $dbWMS = DB::connection('wms_old');
        $BillNo = request()->input('BillNo');
        $exists = $dbWMS->table('rib')
            ->where('BillNo', $BillNo)
            ->exists();
        return response()->json(['exists' => $exists]);
    }
}
