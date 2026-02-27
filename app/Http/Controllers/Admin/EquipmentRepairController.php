<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\EquipmentRepair;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class EquipmentRepairController extends Controller implements HasMiddleware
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
     * 列表頁面
     */
    public function index()
    {
        return view('partials.table', [
            'main' => 'equipment',
            'sub' => 'repairs',
        ]);
    }

    /**
     * Tabulator AJAX 資料
     */
    public function data(Request $request)
    {
        $query = EquipmentRepair::with(['equipment.equipmentType', 'user'])
            ->when($request->repair_status, fn($q, $status) => $q->where('repair_status', $status))
            ->when($request->under_warranty !== null, fn($q) => $q->where('under_warranty', $request->under_warranty))
            ->when($request->equipment_id, fn($q, $equipmentId) => $q->where('equipment_id', $equipmentId))
            ->when($request->search, function ($q, $search) {
                $q->where(function ($query) use ($search) {
                    $query->where('repair_no', 'like', "%{$search}%")
                        ->orWhere('problem_description', 'like', "%{$search}%");
                });
            });

        if ($request->has('sort')) {
            foreach ($request->sort as $sort) {
                $query->orderBy($sort['field'], $sort['dir']);
            }
        } else {
            $query->latest('repair_date');
        }

        $page = $request->page ?? 1;
        $size = $request->size ?? 20;

        $data = $query->paginate($size, ['*'], 'page', $page);

        return response()->json([
            'last_page' => $data->lastPage(),
            'data' => $data->items(),
        ]);
    }

    /**
     * 新增送修表單
     */
    public function create()
    {
        $equipments = Equipment::whereIn('status', [
            Equipment::STATUS_IN_USE,
            Equipment::STATUS_IN_REPAIR,
        ])->with('equipmentType')->get();

        return view('pages.equipment.repairs.create', compact('equipments'));
    }

    /**
     * 儲存送修記錄
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'equipment_id' => 'required|exists:wms.equipment,id',
            'problem_description' => 'required|string',
            'repair_date' => 'required|date',
            'expected_return_date' => 'nullable|date|after:repair_date',
            'vendor_tax_id' => 'nullable|string|max:8',
            'under_warranty' => 'boolean',
            'remarks' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated) {
            // 建立送修記錄
            EquipmentRepair::create([
                ...$validated,
                'user_id' => auth()->id(),
                'repair_status' => EquipmentRepair::STATUS_PENDING,
            ]);

            // 更新設備狀態
            Equipment::findOrFail($validated['equipment_id'])->update([
                'status' => Equipment::STATUS_IN_REPAIR,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => '送修記錄新增成功',
        ]);
    }

    /**
     * 檢視送修詳情
     */
    public function show(EquipmentRepair $repair)
    {
        $repair->load(['equipment.equipmentType', 'user']);

        return view('pages.equipment.repairs.show', compact('repair'));
    }

    /**
     * 編輯送修表單
     */
    public function edit(EquipmentRepair $repair)
    {
        return view('pages.equipment.repairs.edit', compact('repair'));
    }

    /**
     * 更新送修記錄
     */
    public function update(Request $request, EquipmentRepair $repair)
    {
        $validated = $request->validate([
            'problem_description' => 'required|string',
            'repair_date' => 'required|date',
            'expected_return_date' => 'nullable|date|after:repair_date',
            'actual_return_date' => 'nullable|date|after:repair_date',
            'vendor_tax_id' => 'nullable|string|max:8',
            'repair_status' => 'required|in:pending,in_progress,completed,cancelled',
            'repair_result' => 'nullable|string',
            'repair_cost' => 'nullable|numeric|min:0',
            'under_warranty' => 'boolean',
            'remarks' => 'nullable|string',
        ]);

        $repair->update($validated);

        return response()->json([
            'success' => true,
            'message' => '送修記錄更新成功',
        ]);
    }

    /**
     * 完成維修
     */
    public function complete(Request $request, EquipmentRepair $repair)
    {
        $validated = $request->validate([
            'actual_return_date' => 'required|date',
            'repair_result' => 'required|string',
            'repair_cost' => 'nullable|numeric|min:0',
        ]);

        if ($repair->repair_status === EquipmentRepair::STATUS_COMPLETED) {
            return response()->json([
                'success' => false,
                'message' => '此送修單已完成',
            ], 400);
        }

        DB::transaction(function () use ($repair, $validated) {
            // 更新送修記錄
            $repair->update([
                'repair_status' => EquipmentRepair::STATUS_COMPLETED,
                'actual_return_date' => $validated['actual_return_date'],
                'repair_result' => $validated['repair_result'],
                'repair_cost' => $validated['repair_cost'] ?? null,
            ]);

            // 更新設備狀態
            $repair->equipment->update([
                'status' => Equipment::STATUS_AVAILABLE,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => '維修完成',
        ]);
    }

    /**
     * 取消送修
     */
    public function cancel(Request $request, EquipmentRepair $repair)
    {
        $validated = $request->validate([
            'remarks' => 'nullable|string',
        ]);

        if ($repair->repair_status === EquipmentRepair::STATUS_CANCELLED) {
            return response()->json([
                'success' => false,
                'message' => '此送修單已取消',
            ], 400);
        }

        DB::transaction(function () use ($repair, $validated) {
            // 更新送修記錄
            $repair->update([
                'repair_status' => EquipmentRepair::STATUS_CANCELLED,
                'remarks' => $validated['remarks'] ?? $repair->remarks,
            ]);

            // 還原設備狀態
            $repair->equipment->update([
                'status' => Equipment::STATUS_IN_USE,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => '送修已取消',
        ]);
    }

    /**
     * 匯出送修記錄
     */
    public function export(Request $request)
    {
        // TODO: 實作 Excel 匯出
        return response()->json([
            'success' => false,
            'message' => '匯出功能開發中',
        ]);
    }
}
