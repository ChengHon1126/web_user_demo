<?php
/*
    請購單
    @author AI Assistant
    @date 2025-12-16
*/

namespace App\Http\Controllers\Procurement;

use App\Actions\Common\Table;
use App\Http\Controllers\Controller;
use App\Models\WMS\PurchaseRequisitionHeader;
use App\Models\WMS\Warehouse;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class PurchaseRequisitionController extends Controller implements HasMiddleware
{
    // 選單代碼
    public const MENU_CODE = 'menu.12002.';
    protected $purchasers = ['M社採購專員', 'M社採購主管', 'P社採購專員', 'P社採購主管', '庶務採購專員', '庶務採購主管'];
    
    /**
     * 特殊權限角色列表（擁有採購人員權限）
     */
    protected $specialRoles = ['超級管理員', '資訊處-資訊工程師'];

    /**
     * 權限中介層
     * 註：exportExcel 不在此限，匯出 API 不做權限檢查，所有人皆可存取
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:' . self::MENU_CODE . 'view', only: ['index', 'data', 'getWarehouseOptions']),
        ];
    }

    /**
     * 取得倉庫選項 (用於下拉選單 API)
     */
    public function getWarehouseOptions(Request $request)
    {
        return response()->json($this->getWarehouseOptionsArray());
    }

    /**
     * 主列表頁面
     */
    public function index()
    {
        $user = auth()->user();

        return view('pages.procurement.purchase_requisition.index', [
            'title' => '請購單',
            'columns' => $this->columns(),
            'dateFields' => $this->dateFields(),
            'user' => $user,
            'warehouseOptions' => $this->getWarehouseOptionsArray(),
            'purchasers' => $this->purchasers,
            'specialRoles' => $this->specialRoles,
        ]);
    }

    /**
     * 取得倉庫選項陣列 (內部使用)
     * 根據使用者 area_no 篩選：
     * - 如果使用者有 area_no，只能選擇相同 area_no 且非 null 的倉庫
     * - 如果使用者 area_no 為 null，則不限制選擇
     */
    private function getWarehouseOptionsArray()
    {
        $user = auth()->user();
        $userAreaNo = $user ? $user->getAreaCode() : null;
        
        $query = Warehouse::active()
            ->select('warehouse_id', 'name', 'area_no')
            ->orderBy('warehouse_id');
        
        // 如果使用者有 area_no，只顯示相同 area_no 且非 null 的倉庫
        if ($userAreaNo !== null) {
            $query->where('area_no', $userAreaNo)
                  ->whereNotNull('area_no');
        }
        // 如果使用者 area_no 為 null，不限制選擇（顯示所有倉庫）
        
        return $query->get()
            ->map(function ($warehouse) {
                return [
                    'value' => $warehouse->warehouse_id,
                    'label' => "({$warehouse->warehouse_id}){$warehouse->name}",
                ];
            })
            ->toArray();
    }

    /**
     * Tabulator 列表資料來源
     */
    public function data(Request $request)
    {
        [$start, $end] = Table::getRange($request);
        $user = auth()->user();

        // 權限控制：檢查是否有全區權限，或擁有特殊角色（超級管理員、資訊處-資訊工程師）
        $hasSpecialRole = collect($this->specialRoles)->some(function ($role) use ($user) {
            return $user->hasRole($role);
        });
        $canViewAll = $user->can(self::MENU_CODE . 'all_area') || $hasSpecialRole;

      

        // 查詢請購單
        $query = PurchaseRequisitionHeader::select([
            'purchase_requisition_header.*',
            DB::raw("CASE 
                WHEN is_neworold = 0 THEN 'M社(台灣)'
                WHEN is_neworold = 2 THEN 'P社(上海)'
                WHEN is_neworold = 3 THEN '庶務'
                ELSE '' 
            END as is_neworold_label"),
        ])
        ->with(['creatorUser', 'details', 'approvalRequest']);

        // 如果沒有全區權限，只顯示自己創建的
        // if (!$canViewAll) {
        //     $query->where('creator', $user->account_id);
        // }

        // 日期篩選
        if ($start && $end) {
            $query->whereBetween('created_at', [
                Carbon::parse($start)->startOfDay(),
                Carbon::parse($end)->endOfDay()
            ]);
        }

        $requisitions = $query->orderByDesc('created_at')->get();

        // 取得所有創建者的 account_id（使用 map 避免觸發 accessor）
        $creatorIds = $requisitions->map(function ($item) {
            return $item->getAttributes()['creator'] ?? null;
        })->unique()->filter();
        
        // 從 wms 資料庫批量查詢所有相關用戶（User 默認已連接 wms）
        $users = User::whereIn('account_id', $creatorIds)
            ->get()
            ->keyBy('account_id');

        // 收集所有料號，用於批量查詢品名
        $allItemCodes = [];
        $requisitions->each(function ($requisition) use (&$allItemCodes) {
            if ($requisition->details) {
                foreach ($requisition->details as $detail) {
                    if ($detail->item_code) {
                        $allItemCodes[] = $detail->item_code;
                    }
                }
            }
        });
        $allItemCodes = array_unique($allItemCodes);

        // 批量查詢品名（從 T8 資料庫）
        $materialNames = [];
        if (!empty($allItemCodes)) {
            $materials = DB::connection('t8_online')
                ->table('comMaterialGroup')
                ->select('MaterialId', 'MaterialName')
                ->whereIn('MaterialId', $allItemCodes)
                ->get()
                ->keyBy('MaterialId');
            
            foreach ($materials as $material) {
                $materialNames[$material->MaterialId] = $material->MaterialName;
            }
        }

        // 處理每筆請購單的資料
        $requisitions->each(function ($requisition) use ($users, $materialNames) {
            // 格式化申請人為「人名(工號)」
            $creatorId = $requisition->getAttributes()['creator'] ?? null;
            $user = $users->get($creatorId);
            $requisition->creator_name = $user 
                ? "{$user->name}({$user->account_id})" 
                : $creatorId;
            
            // 格式化電梯編號（從原始屬性中取得）
            $elevatorId = $requisition->getAttributes()['elevator_id'] ?? '';
            $requisition->elevator_id_display = $elevatorId ?: '-';
            
            // 使用 Model 的 accessor 取得當前狀態標籤（優先使用新的 approval_status）
            // 注意：不能賦值給 status_label，因為它有自己的 accessor 會覆蓋
            $requisition->current_status_label_display = $requisition->current_status_label;
            
            // 加上簽核 UUID（用於跳轉）
            $requisition->approval_request_uuid = $requisition->approvalRequest?->uuid ?? null;

            // 處理料號、品名和採購單號（多個明細項以逗號分隔）
            $itemCodes = [];
            $materialNamesList = [];
            $gpoNos = [];
            
            if ($requisition->details) {
                foreach ($requisition->details as $detail) {
                    if ($detail->item_code) {
                        $itemCodes[] = $detail->item_code;
                        // 從批量查詢結果中取得品名
                        if (isset($materialNames[$detail->item_code])) {
                            $materialNamesList[] = $materialNames[$detail->item_code];
                        }
                    }
                    // 收集採購單號
                    if ($detail->gpo_no) {
                        $gpoNos[] = $detail->gpo_no;
                    }
                }
            }
            
            $requisition->item_code = !empty($itemCodes) ? implode(',', $itemCodes) : '-';
            $requisition->material_name = !empty($materialNamesList) ? implode(',', $materialNamesList) : '-';
            $requisition->gpo_no = !empty($gpoNos) ? implode(',', $gpoNos) : '-';
        });

        return response()->json($requisitions);
    }

    /**
     * 取得欄位對應
     */
    private function columns(): array
    {
        return [
            'id' => '請購單號',
            'is_neworold_label' => '採購類型',
            'contractno' => '合約編號',
            'company_name' => '公司名稱',
            'elevator_id_display' => '作番號',
            'item_code' => '料號',
            'material_name' => '品名',
            'creator_name' => '申請人',
            'gpo_no' => '採購單號',
            // 'reason_for_purchase' => '請購原因',
            'current_status_label_display' => '狀態',
            'created_at' => '建立時間',
        ];
    }

    /**
     * 日期欄位
     */
    private function dateFields(): array
    {
        return [
            'created_at',
        ];
    }
}
