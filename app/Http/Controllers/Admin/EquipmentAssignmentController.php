<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\EquipmentAssignment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class EquipmentAssignmentController extends Controller implements HasMiddleware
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
    public function index($equipmentId = null)
    {
        $is_available = Equipment::where('status', 'available')->where('id', $equipmentId)->first();
        return view('pages.admin.equipment.assignments.table-detail', [
            'title' => '設備領用記錄',
            'isAvailable' => $is_available,
            'detailId' => $equipmentId,
            'detail' => 'assignments',
        ]);
    }

    /**
     * Tabulator AJAX 資料
     */
    public function data(Request $request, $equipmentId = null)
    {
        $assignments = EquipmentAssignment::with(['assignedByUser', 'returnedByUser', 'user'])
            ->where('equipment_id', $equipmentId)
            ->get();

        return response()->json($assignments);
    }

    /**
     * 新增領取表單
     */
    public function create($equipmentId = null)
    {
        $equipment = Equipment::where('id', $equipmentId)->first();
        return view('pages.admin.equipment.assignments.create',[
            'equipment' => $equipment,
            'operator' => auth()->id(), //操作人
            'users' => User::getActiveUsers(),
            'isEdit' => false,
        ]);
    }

    /**
     * 儲存領取記錄
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'equipment_id' => 'required|exists:equipments,id',
            'user_id' => 'required|exists:users,id',
            'assigned_by' => 'required|exists:users,id',
            'assigned_at' => 'required|date',
            'assignment_remarks' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated, $request) {
            // 建立領取記錄
            EquipmentAssignment::create([
                ...$validated,
                'status' => EquipmentAssignment::STATUS_ACTIVE,
            ]);

            // 更新設備狀態
            Equipment::findOrFail($validated['equipment_id'])->update([
                'status' => Equipment::STATUS_IN_USE,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => '設備領取成功',
        ]);
    }

    /**
     * 檢視領取詳情
     */
    public function show(EquipmentAssignment $assignment)
    {
        $assignment->load(['equipment.equipmentType', 'user', 'assignedByUser', 'returnedByUser']);

        return view('pages.equipment.assignments.show', compact('assignment'));
    }

    /**
     * 歸還設備
     */
    public function return(Request $request, EquipmentAssignment $assignment)
    {
        $validated = $request->validate([
            'returned_at' => 'required|date',
            'return_remarks' => 'nullable|string',
        ]);

        if ($assignment->status !== EquipmentAssignment::STATUS_ACTIVE) {
            return response()->json([
                'success' => false,
                'message' => '此設備已歸還',
            ], 400);
        }

        DB::transaction(function () use ($assignment, $validated) {
            // 更新領取記錄
            $assignment->update([
                'status' => EquipmentAssignment::STATUS_RETURNED,
                'returned_at' => $validated['returned_at'],
                'return_remarks' => $validated['return_remarks'] ?? null,
                'returned_by' => auth()->id(),
            ]);

            // 更新設備狀態
            $assignment->equipment->update([
                'status' => Equipment::STATUS_AVAILABLE,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => '設備歸還成功',
        ]);
    }

    /**
     * 我的設備清單
     */
    public function myEquipments()
    {
        $assignments = EquipmentAssignment::with(['equipment.equipmentType', 'equipment.phoneNumber'])
            ->where('user_id', auth()->id())
            ->where('status', EquipmentAssignment::STATUS_ACTIVE)
            ->get();

        return view('pages.equipment.assignments.my', compact('assignments'));
    }

    /**
     * 匯出領取記錄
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
