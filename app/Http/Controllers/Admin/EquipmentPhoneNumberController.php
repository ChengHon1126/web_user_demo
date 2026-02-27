<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\EquipmentPhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class EquipmentPhoneNumberController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.1011.view',    only: ['index', 'data']),
            new Middleware('permission:menu.1011.create',  only: ['create', 'store']),
            new Middleware('permission:menu.1011.edit',    only: ['edit', 'update']),
        ];
    }

    /**
     * Tabulator AJAX 資料
     */
    public function data(Equipment $equipment = null)
    {
        $phoneNumbers = EquipmentPhoneNumber::with('creator')->where('equipment_id', $equipment->id)->get();
        $data = $phoneNumbers->map(function($item) {
            return [
                'id' => $item->id,
                'equipment_id' => $item->equipment_id,
                'phone_number' => $item->phone_number,
                'telecom_operator' => $item->telecom_operator,
                'plan_name' => $item->plan_name,
                'monthly_fee' => $item->monthly_fee,
                'contract_start_date' => $item->contract_start_date ? $item->contract_start_date->format('Y-m-d') : '',
                'contract_end_date' => $item->contract_end_date ? $item->contract_end_date->format('Y-m-d') : '',
                'status' => $item->status,
                'remarks' => $item->remarks,
                'created_id' => $item->creator ? $item->creator->id : '',
                'created_by' => $item->creator ? $item->creator->name : '',
                'created_at' => $item->created_at ? $item->created_at->format('Y-m-d H:i') : '',
            ];
        });
        return response()->json($data);
    }

    /**
     * 新增門號
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'equipment_id' => 'required|exists:wms.equipments,id',
            'phone_number' => 'required|string|max:20|unique:wms.equipment_phone_numbers',
            'telecom_operator' => 'nullable|string|max:100',
            'plan_name' => 'nullable|string|max:255',
            'monthly_fee' => 'nullable|numeric|min:0',
            'contract_start_date' => 'nullable|date',
            'contract_end_date' => 'nullable|date|after:contract_start_date',
            'status' => 'required|in:active,suspended,cancelled',
            'remarks' => 'nullable|string',
        ]);

        // 檢查設備是否為手機
        $equipment = Equipment::with('equipmentType')->findOrFail($validated['equipment_id']);
        if ($equipment->equipmentType->category !== 'mobile') {
            return response()->json([
                'success' => false,
                'message' => '只有手機設備才能新增門號',
            ], 400);
        }

        EquipmentPhoneNumber::create($validated);

        return response()->json([
            'success' => true,
            'message' => '門號新增成功',
        ]);
    }

    /**
     * 檢視門號詳情
     */
    public function create(Equipment $equipment = null)
    {
        return view('pages.admin.equipment.phone_numbers.create', [
            'isEdit' => false,
            'equipment_id' => $equipment->id,
        ]);
    }
    public function edit(Equipment $equipment = null, EquipmentPhoneNumber $phoneNumber = null)
    {
        // 在模型上新增臨時屬性
        $phoneNumber->formatted_start_date = $phoneNumber->contract_start_date?->format('Y-m-d');
        $phoneNumber->formatted_end_date = $phoneNumber->contract_end_date?->format('Y-m-d');

        return view('pages.admin.equipment.phone_numbers.create', [
            'isEdit' => true,
            'data' => $phoneNumber,
            'equipment_id' => $equipment->id,
        ]);
    }

    /**
     * 更新門號
     */
    public function update(Request $request)
    {
        $phoneNumber = EquipmentPhoneNumber::findOrFail($request->id);

        if (!$phoneNumber) return response()->json(null);
        $validated = $request->validate([
            'phone_number' => 'required|string|max:20',
            'telecom_operator' => 'nullable|string|max:100',
            'plan_name' => 'nullable|string|max:255',
            'monthly_fee' => 'nullable|numeric|min:0',
            'contract_start_date' => 'nullable|date',
            'contract_end_date' => 'nullable|date|after:contract_start_date',
            'status' => 'required|in:active,suspended,cancelled',
            'remarks' => 'nullable|string',
        ]);

        $phoneNumber->update($validated);

        return response()->json([
            'success' => true,
            'message' => '門號更新成功',
        ]);
    }

    /**
     * 刪除門號
     */
    public function destroy(Equipment $equipment = null, EquipmentPhoneNumber $phoneNumber = null)
    {
        $phoneNumber->delete();

        return response()->json([
            'success' => true,
            'message' => '門號刪除成功',
        ]);
    }
}
