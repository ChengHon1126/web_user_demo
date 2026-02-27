<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\EquipmentPhoneNumber;
use App\Models\EquipmentType;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class EquipmentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.1012.view',    only: ['index', 'data']),
            new Middleware('permission:menu.1012.create',  only: ['create', 'store']),
            new Middleware('permission:menu.1012.edit',    only: ['edit', 'update']),
            new Middleware('permission:menu.1012.delete',  only: ['destroy']),
        ];
    }

    /**
     * 列表頁面
     */
    public function index()
    {
        return view("partials.table", [
            'title' => '資訊設備',
            'main' => 'admin',
            'sub' => 'equipment',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            'create' => '新增設備',
            'toolbars' => 'pages/admin/equipment/toolbar',
        ]);
    }

    /**
     * Tabulator AJAX 資料
     */
    public function data(Request $request)
    {
        $dbT8 = DB::connection('t8_online');

        // 先取得所有設備資料
        $equipments = Equipment::with(['equipmentType', 'phoneNumber'])
            ->orderBy('id','desc')
            ->get();

        // 收集所有不重複的廠商統編
        $vendorTaxIds = $equipments->pluck('vendor_tax_id')->filter()->unique()->toArray();

        // 批次查詢廠商資料
        $vendors = [];
        if (!empty($vendorTaxIds)) {
            $vendors = $dbT8->table('comBusinessPartner')
                ->select('BizPartnerId', 'BizPartnerName')
                ->whereIn('BizPartnerId', $vendorTaxIds)
                ->get()
                ->keyBy('BizPartnerId');
        }

        $data = $equipments->map(function($item) use ($vendors) {
            return [
                'id' => $item->id,
                'stock_in_date' => $item->stock_in_date->format('Y-m-d'),
                'general_no'  => $item->general_no,
                'it_no'  => $item->it_no,
                't8_code'  => $item->t8_code,
                'equipment_type' => $item->equipmentType?->name ?? '',
                'brand' => $item->brand,
                'model' => $item->model,
                'serial_no' => $item->serial_no,
                'vendor_tax_id' => $item->vendor_tax_id,
                'vendor_name' => isset($vendors[$item->vendor_tax_id]) ? $vendors[$item->vendor_tax_id]->BizPartnerName : '',
                'purchase_price' => $item->purchase_price,
                'warranty_months' => $item->warranty_months,
                'status' => $item->status,
                'status_label' => $item->getStatusLabel(),
                'status_color' => $item->getStatusColor(),
                'specs' => $item->specs,
                'remarks' => $item->remarks,
                'created_id' => $item->creator ? $item->creator->id : '',
                'created_by' => $item->creator ? $item->creator->name : '',
                'created_at' => $item->created_at ? $item->created_at->format('Y-m-d H:i') : '',
            ];
        });
        return response()->json($data);
    }

    /**
     * 新增設備表單
     */
    public function create()
    {
        // 取得啟用的設備類型
        $equipmentTypes = EquipmentType::active()
            ->orderBy('code')
            ->get();
        $statusOptions = Equipment::getStatusOptions();
        return view('pages.admin.equipment.create', [
            'isEdit' => false,
            'equipmentTypes' => $equipmentTypes,
            'statusOptions' => $statusOptions,
        ]);
    }

    /**
     * 儲存新設備
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'equipment_type_id' => 'required|exists:equipment_types,id',
                'general_no' => 'required|string|max:50|unique:equipments',
                'it_no' => 'nullable|string|max:50|unique:equipments',
                't8_code' => 'nullable|string|max:50',
                'brand' => 'nullable|string|max:100',
                'model' => 'nullable|string|max:100',
                'serial_no' => 'nullable|string|max:100',
                'vendor_tax_id' => 'nullable|string|max:8',
                'stock_in_date' => 'nullable|date',
                'purchase_price' => 'nullable|numeric|min:0',
                'warranty_months' => 'nullable|integer|min:0',
                'specs' => 'nullable|string',
                'remarks' => 'nullable|string',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => '驗證失敗',
                'errors' => $e->errors()
            ], 422);
        }
        Equipment::create([
            ...$validated,
            'status' => 'available', // 新設備預設為可用
        ]);

        return response()->json([
            'success' => true,
            'message' => '設備新增成功',
        ]);
    }

    /**
     * 編輯表單
     */
    public function edit(Equipment $equipment)
    {
        $equipmentType = EquipmentType::find($equipment->equipment_type_id);
        $categoryLabel = EquipmentType::getCategoryLabel($equipmentType->category);
        $statusOptions = Equipment::getStatusOptions();
        $detailCount = EquipmentPhoneNumber::where('equipment_id', $equipment->id)->count();

        return view('pages.admin.equipment.create', [
            'isEdit' => true,
            'data' => $equipment,
            'detailCount' => $detailCount,
            'categoryLabel' => $categoryLabel,
            'statusOptions' => $statusOptions,
        ]);
    }

    /**
     * 更新設備
     */
    public function update(Request $request, Equipment $equipment)
    {
        try {
            $validated = $request->validate([
                'general_no' => 'required|string|max:50|unique:equipments,general_no,' . $equipment->id,
                'it_no' => 'nullable|string|max:50|unique:equipments,it_no,' . $equipment->id,
                't8_code' => 'nullable|string|max:50',
                'equipment_type_id' => 'required|exists:equipment_types,id',
                'brand' => 'nullable|string|max:100',
                'model' => 'nullable|string|max:100',
                'serial_no' => 'nullable|string|max:100',
                'vendor_tax_id' => 'nullable|string|max:8',
                'stock_in_date' => 'nullable|date',
                'purchase_price' => 'nullable|numeric|min:0',
                'warranty_months' => 'nullable|integer|min:0',
                'status' => 'required|in:available,in_use,in_repair,retired,lost',
                'specs' => 'nullable|string',
                'remarks' => 'nullable|string',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => '驗證失敗',
                'errors' => $e->errors()
            ], 422);
        }

        $equipment->update($validated);

        return response()->json([
            'success' => true,
            'message' => '設備更新成功',
        ]);
    }

    /**
     * 軟刪除
     */
    public function destroy(Equipment $equipment)
    {
        // 檢查是否有使用中的領取記錄
        if ($equipment->currentAssignment) {
            return response()->json([
                'success' => false,
                'message' => '此設備目前正在使用中,無法刪除',
            ], 400);
        }

        $equipment->delete();

        return response()->json([
            'success' => true,
            'message' => '設備刪除成功',
        ]);
    }

    /**
     * 還原軟刪除
     */
    public function restore($id)
    {
        $equipment = Equipment::withTrashed()->findOrFail($id);
        $equipment->restore();

        return response()->json([
            'success' => true,
            'message' => '設備還原成功',
        ]);
    }

    /**
     * 取得預覽總務編號 (AJAX)
     */
    public function getGeneralNoPreview(Request $request)
    {
        $typeId = $request->input('equipment_type_id');
        $stockInDate = $request->input('stock_in_date') ?? Carbon::Today()->format('Y-m-d');

        if (!$typeId || !$stockInDate) {
            return response()->json([
                'success' => false,
                'message' => '請選擇設備類型和入庫日期'
            ]);
        }

        $type = EquipmentType::find($typeId);
        $result = Equipment::generateGeneralNo($type, $stockInDate);
        return response()->json([
            'success' => true,
            'general_no' => $result['general_no'],
            'breakdown' => $result['breakdown']
        ]);
    }
    /**
     * 取得預覽資訊編號 (AJAX)
     */
    public function getItNoPreview(Request $request)
    {
        try {
            $typeId = $request->input('equipment_type_id');
            $stockInDate = $request->input('stock_in_date');

            if (!$typeId || !$stockInDate) {
                return response()->json([
                    'success' => false,
                    'message' => '請選擇設備類型和入庫日期'
                ]);
            }

            $type = EquipmentType::findOrFail($typeId);
            $result = Equipment::generateItNo($type, $stockInDate);
            return response()->json([
                'success' => true,
                'it_no' => $result['it_no'],
                'breakdown' => $result['breakdown']
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '產生資訊編號失敗: ' . $e->getMessage()
            ], 500);
        }
    }

}
