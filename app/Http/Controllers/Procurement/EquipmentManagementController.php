<?php
/*
    公務手機設備管理
    @author Eric
    @date 2025-09-02
*/

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use App\Models\WMS\BusinessPhone;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Models\WMS\LocationLast;


class EquipmentManagementController extends Controller implements HasMiddleware
{

    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.12003.view',    only: ['index']),
            new Middleware('permission:menu.12003.edit',    only: ['edit', 'update']),
        ];
    }

    //列表
    public function index()
    {
        return view("partials.table", [
            'title' => '設備管理-公務手機',
            'stitle' => '設備管理-公務手機',
            'main' => 'procurement',
            'sub' => 'equipment_management',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
        ]);
    }

    //列表資料
    public function data(Request $request)
    {

        $data = BusinessPhone::where('is_delete', 0)->get();
        return response()->json($data);
    }
    // 取得選單資料 + 單筆 business_phone
    private function getFormData($id = null)
    {
        // 所有選單資料
        $formData = BusinessPhone::where('is_delete', 0)->get();

        // 單筆資料
        $businessPhone = null;
        if ($id) {
            $businessPhone = BusinessPhone::where('is_delete', 0)->findOrFail($id);
        }

        return [
            'formData'      => $formData,
            'businessPhone' => $businessPhone,
        ];
    }
    // 編輯
    public function editEquipment($id)
    {
        $data = $this->getFormData($id);

        return view('pages.procurement.equipment.equipment-edit', $data);
    }

    // 更新
    public function updateEquipment(Request $request, $id)
    {
        try {
            $phone = BusinessPhone::findOrFail($id);

            $updateData = [
                'department_name' => $request->input('department_name', $phone->department_name),
                'phone_number'    => $request->input('phone_number', $phone->phone_number),
                'accountid'       => $request->input('accountid', $phone->accountid),
                'account_name'    => $request->input('account_name', $phone->account_name),
                'property_number' => $request->input('property_number', $phone->property_number),
                'note'            => $request->input('note') ?? $phone->note,
            ];


            $user = Auth::user();
            $accountId = $user->account_id;
            $now = Carbon::now()->format('Y-m-d H:i:s');
            if ($request->has('is_delete') && $request->input('is_delete') === '1') {
                $updateData['is_delete'] = '1';
                $updateData['update_log'] = "{$accountId}於{$now}在系統刪除資料";
            } else {
                $updateData['update_log'] = "{$accountId}於{$now}在系統修改資料";
            }
            // 更新資料
            $phone->update($updateData);

            // -------------------------------
            // 更新後檢查 location_last（僅當 accountid 與 account_name 都有值）
            // -------------------------------
            if (!empty($phone->accountid) && !empty($phone->account_name)) {
                $location = LocationLast::firstOrCreate(
                    ['account_id' => $phone->accountid], // 查詢條件
                    ['name' => $phone->account_name]     // 不存在就新增
                );
                $locationInserted = $location->wasRecentlyCreated;
            } else {
                $locationInserted = false;
            }

            return response()->json([
                'success' => true,
                'message' => '更新成功：'.$locationInserted
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '更新失敗：' . $e->getMessage()
            ], 500);
        }
    }
}
