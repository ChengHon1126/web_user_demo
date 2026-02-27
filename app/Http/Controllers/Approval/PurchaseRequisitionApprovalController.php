<?php
/*
    請購單簽核
    @author AI Assistant
    @date 2025-12-19
*/

namespace App\Http\Controllers\Approval;

use App\Http\Controllers\FlowController;
use App\Models\WMS\PurchaseRequisitionHeader;
use App\Models\WMS\PurchaseRequisitionDetail;
use App\Models\WMS\PurchaseRequisitionSubItem;
use App\Models\WMS\Contract;
use App\Models\WMS\Wipwholestatus;
use App\Models\WMS\Warehouse;
use App\Models\ApprovalRequest;
use App\Models\User;
use App\Services\PurchaseOrderService;
use App\Services\ProcurementService;
use App\Actions\Common\File;
use App\Http\Resources\FileResource;
use App\Models\Files as FilesModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class PurchaseRequisitionApprovalController extends FlowController implements HasMiddleware
{
    const FLOW_SLUG   = 'PurchaseRequisition';
    const FLOW_HEIGHT = '500px';
    const FLOW_SCROLL = false;
    const FLOW_TITLE  = '請購單';
    const FLOW_VIEW   = 'pages.approval.purchase_requisition.index';
    const FLOW_JS     = 'approval/purchase_requisition';

    // 選單代碼
    public const MENU_CODE = 'menu.12002.';

    /**
     * 採購人員步驟名稱列表
     */
    protected $purchasers = ['M社採購專員A','M社採購專員B','採購發包總處-副總','M社採購專員', 'M社採購主管', 'P社採購專員', 'P社採購主管', '庶務採購專員', '庶務採購主管'];
    
    /**
     * 特殊權限角色列表（擁有採購人員權限）
     */
    protected $specialRoles = ['超級管理員', '資訊處-資訊工程師','總經理'];

    /**
     * 權限中介層
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:' . self::MENU_CODE . 'create', only: ['create', 'store']),
            new Middleware('permission:' . self::MENU_CODE . 'edit', only: ['show', 'update', 'edit']),
        ];
    }

    /**
     * 驗證預交日期（P社上海專用）
     * @param array $details - 明細項目陣列
     * @param string $applicationDate - 申請日期
     * @param bool $isUrgent - 是否為急件
     * @param int $isNeworold - 是否為 P社上海 (2)
     * @return array - 驗證錯誤訊息陣列
     */
    /**
     * 驗證預定交貨日（P社上海專用 - Header 欄位）
     * @param string $deliveryDate - 預定交貨日
     * @param string $applicationDate - 申請日期
     * @param bool $isUrgent - 是否為急件
     * @param int $isNeworold - 是否為 P社上海 (2)
     * @return string|null - 錯誤訊息或 null
     */
    protected function validateHeaderDeliveryDate($deliveryDate, $applicationDate, $isUrgent, $isNeworold)
    {
        // 只在 P社上海 時驗證
        if ($isNeworold != 2) {
            return null;
        }

        // 如果勾選急件，不限制預定交貨日
        if ($isUrgent) {
            return null;
        }

        // 如果沒有預定交貨日，由 required 規則處理
        if (empty($deliveryDate)) {
            return null;
        }

        // 計算最小預定交貨日（申請日期 + 21天）
        $appDate = new \DateTime($applicationDate);
        $minDeliveryDate = (clone $appDate)->modify('+21 days');

        $deliveryDateObj = new \DateTime($deliveryDate);
        if ($deliveryDateObj < $minDeliveryDate) {
            return sprintf(
                '預定交貨日（%s）必須至少距離申請日期三個禮拜（最早：%s），或勾選急件並填寫原因。',
                $deliveryDate,
                $minDeliveryDate->format('Y-m-d')
            );
        }

        return null;
    }

    /**
     * 驗證預交日期（P社上海專用 - Detail 欄位，已廢棄）
     * @deprecated 現在 delivery_date 在 header，使用 validateHeaderDeliveryDate 代替
     */
    protected function validateDeliveryDates($details, $applicationDate, $isUrgent, $isNeworold)
    {
        $errors = [];

        // 只在 P社上海 時驗證
        if ($isNeworold != 2) {
            return $errors;
        }

        // 如果勾選急件，不限制預交日期
        if ($isUrgent) {
            return $errors;
        }

        // 計算最小預交日期（申請日期 + 21天）
        $appDate = new \DateTime($applicationDate);
        $minDeliveryDate = (clone $appDate)->modify('+21 days');

        foreach ($details as $index => $detail) {
            if (empty($detail['delivery_date'])) {
                continue; // 由 required 規則處理
            }

            $deliveryDate = new \DateTime($detail['delivery_date']);
            if ($deliveryDate < $minDeliveryDate) {
                $errors[] = sprintf(
                    '項目 %d 的預交日期（%s）必須至少距離申請日期三個禮拜（最早：%s），或勾選急件並填寫原因。',
                    $index + 1,
                    $detail['delivery_date'],
                    $minDeliveryDate->format('Y-m-d')
                );
            }
        }

        return $errors;
    }

    /**
     * 新增請購單表單
     */
    public function create(Request $request)
    {
        $contractno = $request->input('contractno', '');

        extract($this->get_form_data($contractno));
        
        return $this->createApprovalForm([
            'mainData' => [
                'contractno'    => $contractno,
                'creator'       => auth()->user()->name . '(' . auth()->user()->account_id . ')',
                // 新增欄位初始值
                'qc_determination'      => null,
                'is_urgent'             => false,
                'urgent_reason'         => null,
                'urgent_attachments'    => [],
                'misc_facilityno'       => null,
            ],
            'options' => [
                'contracts'  => $contracts,
                'companies'  => $companies,
                'inventory'  => $inventory,
                'facilities' => $facilities,
                'warehouses' => $warehouses,
            ],
            'detailItems' => [],
            'isCompleted' => false,  // 新建時永遠是 false
        ]);
    }

    /**
     * 編輯請購單（兼容舊資料，支援直接通過 id 訪問）
     * 如果有 approvalRequest，重定向到簽核路由；否則顯示請購單資料（舊資料兼容）
     */
    public function edit(Request $request, $id)
    {
        $model = PurchaseRequisitionHeader::with(['details.subItems', 'details.attachments', 'approvalRequest'])
            ->where('id', $id)
            ->firstOrFail();
        
        // 如果有 approvalRequest，重定向到簽核路由
        if ($model->approvalRequest) {
            $readonly = $request->get('readonly', 0);
            $url = '/request/' . $model->approvalRequest->uuid;
            if ($readonly == 1 || $readonly === '1') {
                $url .= '?readonly=1';
            }
            return redirect($url);
        }
        
        // 如果沒有 approvalRequest（舊資料），直接顯示請購單資料
        // 使用 show 方法的邏輯，但不依賴 approvalRequest
        extract($this->get_form_data($model->id));
        session(['condition_data' => [
            'isOverPrice' => $isOverPrice,
            'isSimpleItem' => $isSimpleItem,
            'is_design_dept' => $is_design_dept,

        ]]);
        
        // 判斷是否可以查看和編輯供應商及報價
        $user = auth()->user();
        $roles = $user->roles->pluck('name')->toArray();
        
        // 判斷是否可以查看（用戶角色是否在採購人員角色列表中或特殊權限角色列表中）
        $canViewSupplier = !empty(array_intersect($roles, $this->purchasers)) || 
                          !empty(array_intersect($roles, $this->specialRoles));
        
        // 判斷是否可以編輯
        $isPurchaserRole = !empty(array_intersect($roles, $this->purchasers));
        $canEditSupplier = $isPurchaserRole;
        
        // 判斷是否已完成（舊資料使用 status 判斷）
        $isCompleted = $model->status === PurchaseRequisitionHeader::STATUS_APPROVED || 
                      $model->status === PurchaseRequisitionHeader::STATUS_COMPLETED;
        
        // 手動查詢創建者（跨資料庫）
        $creatorAccountId = DB::connection('wms_old')
            ->table('purchase_requisition_header')
            ->where('id', $id)
            ->value('creator');
        $creatorUser = User::where('account_id', $creatorAccountId)->first();
        $creatorName = $creatorUser ? ($creatorUser->name . '(' . $creatorAccountId . ')') : $creatorAccountId;
        
        // 判斷是否為 readonly 模式
        $readonly = $request->get('readonly', 0);
        $isReadonly = $readonly == 1 || $readonly === '1';
        
        // 使用相同的視圖，但傳入簡化的流程資料（舊資料沒有簽核流程）
        return $this->view(static::FLOW_VIEW, [
            'isCreate'  => false,
            'isStart'   => false,
            'isDraft'   => false,
            'currentStep' => null,
            'currentUsersId' => [],
            'currentUsers' => collect([]), // 視圖組件需要此變數
            'approvalIframe' => false,
            'allData'   => [
                'isCreate'  => false,
                'isStart' => false,
                'isDraft'   => false,
                'title'         => static::FLOW_TITLE,
                'js'            => static::FLOW_JS,
                'havePermit'    => false, // 舊資料預設無提交權限
                'flow'          => [ // 舊資料提供空的流程結構
                    'definition'    => null,
                    'request'       => null,
                    'uuid'          => null,
                    'status'        => null,
                    'currentUsers'  => collect([]),
                    'currentStep'   => null,
                    'isAddSign'     => false,
                    'nextStep'      => null,
                    'backSteps'     => [],
                    'logs'          => [],
                    'slugs'         => [],
                    'users'         => [],
                    'height'        => static::FLOW_HEIGHT,
                    'scroll'        => static::FLOW_SCROLL,
                ],
                'mainData' => [
                    'id'                    => $model->id,
                    'contractno'            => $model->contractno,
                    'company_name'          => $model->company_name,
                    'elevator_id'           => $model->elevator_id ? explode(',', $model->elevator_id) : [],
                    'creator'               => $creatorName,
                    'reason_for_purchase'   => $model->reason_for_purchase,
                    'is_neworold'           => $model->is_neworold,
                    'is_neworold_label'     => $model->is_neworold_label,
                    'status'                => $model->status,
                    'status_label'          => $model->status_label,
                    'created_date'          => $model->created_at->format('Y-m-d'),
                    // 新增欄位
                    'qc_determination'      => $model->qc_determination,
                    'is_urgent'             => (bool) $model->is_urgent,
                    'urgent_reason'         => $model->urgent_reason,
                    'urgent_attachments'    => FileResource::collection($model->urgent_attachments)->resolve(),
                ],
                'options' => [
                    'contracts'  => $contracts,
                    'companies'  => $companies,
                    'inventory'  => $inventory,
                    'facilities' => $facilities,
                    'warehouses' => $warehouses,
                ],
                'detailItems' => $model->details->load(['subItems', 'attachments'])->map(function ($detail) {
                    $detailArray = $detail->toArray();
                    $detailArray['is_assembly'] = (bool) $detail->is_assembly;
                    
                    if (is_null($detailArray['total_sale']) && !is_null($detailArray['sale_price']) && !is_null($detailArray['quantity'])) {
                        $detailArray['total_sale'] = $detailArray['sale_price'] * $detailArray['quantity'];
                    }
                    
                    $detailArray['attachments'] = FileResource::collection($detail->attachments)->resolve();
                    
                    if ($detail->item_code) {
                        $materialInfo = DB::connection('t8_online')
                            ->table('comMaterialGroup')
                            ->select('MaterialId', 'MaterialName')
                            ->where('MaterialId', $detail->item_code)
                            ->first();
                        
                        if ($materialInfo) {
                            $detailArray['item_code_display'] = "{$materialInfo->MaterialId} - {$materialInfo->MaterialName}";
                        }
                    }
                    
                    if ($detail->subItems && $detail->subItems->count() > 0) {
                        $detailArray['sub_items'] = $detail->subItems->map(function ($subItem) {
                            $subItemArray = $subItem->toArray();
                            
                            if ($subItem->item_name) {
                                $materialInfo = DB::connection('t8_online')
                                    ->table('comMaterialGroup')
                                    ->select('MaterialId', 'MaterialName')
                                    ->where('MaterialId', $subItem->item_name)
                                    ->first();
                                
                                if ($materialInfo) {
                                    $subItemArray['item_name_display'] = "{$materialInfo->MaterialId} - {$materialInfo->MaterialName}";
                                }
                            }
                            return $subItemArray;
                        })->toArray();
                    } else {
                        $detailArray['sub_items'] = [];
                    }
                    
                    return $detailArray;
                })->toArray(),
                'canViewSupplier' => $canViewSupplier,
                'canEditSupplier' => $canEditSupplier,
                'isCompleted' => $isCompleted,
                'isReadonly' => $isReadonly,
                'isOldData' => true, // 標記為舊資料
            ]
        ]);
    }

    /**
     * 顯示請購單詳情（用於簽核）
     */
    public function show($id)
    {
        $model = PurchaseRequisitionHeader::with(['details.subItems', 'details.attachments', 'approvalRequest.currentUsers.user'])
            ->where('id', $id)
            ->firstOrFail();
        
        // 如果沒有 approvalRequest，無法顯示簽核表單
        if (!$model->approvalRequest) {
            abort(404, '此請購單尚未建立簽核流程');
        }
    
        extract($this->get_form_data($model->id));
        // ddd($isOverPrice);
        session(['condition_data' => [
            'isOverPrice' => $isOverPrice,
            'isSimpleItem' => $isSimpleItem,
            'is_design_dept' => $is_design_dept,
        ]]);
        
        // 判斷是否可以查看和編輯供應商及報價
        $user = auth()->user();

        // 獲取用戶角色
        $roles = $user->roles->pluck('name')->toArray();
        
        // 判斷當前步驟是否為採購人員步驟
        $approvalRequest = $model->approvalRequest;
        $currentStepName = '';
        $currentUserIds = [];
        
        if ($approvalRequest) {
            // 載入 currentStep 關聯以訪問 step_name
            $approvalRequest->load('currentStep');
            $currentStepName = $approvalRequest->currentStep->step_name ?? '';
            $currentUserIds = $approvalRequest->currentUsers->pluck('user.account_id')->toArray();
        }
        
        // 判斷是否可以查看（用戶角色是否在採購人員角色列表中或特殊權限角色列表中）
        $canViewSupplier = !empty(array_intersect($roles, $this->purchasers)) || 
                          !empty(array_intersect($roles, $this->specialRoles));
        
        // 判斷是否可以編輯
        // 特殊權限角色：直接擁有編輯權限
        // 採購人員：需要當前步驟為採購人員步驟 且 當前用戶在簽核人員中
        $hasSpecialRole = !empty(array_intersect($roles, $this->specialRoles));
        $isPurchaserRole = !empty(array_intersect($roles, $this->purchasers));
        
        $canEditSupplier = ($isPurchaserRole
                        //   &&  in_array($currentStepName, $this->purchasers) 
                        //   &&  in_array(auth()->user()->account_id, $currentUserIds)
                        );
        
        // 判斷是否已完成簽核（approval_status == 3）
        $isCompleted = $model->approval_status == 3;
        
        // 手動查詢創建者（跨資料庫）
        $creatorAccountId = DB::connection('wms_old')
            ->table('purchase_requisition_header')
            ->where('id', $id)
            ->value('creator');
        $creatorUser = User::where('account_id', $creatorAccountId)->first();
        $creatorName = $creatorUser ? ($creatorUser->name . '(' . $creatorAccountId . ')') : $creatorAccountId;
        
        return $this->showApprovalForm($model, [
            'mainData' => [
                'id'                    => $model->id,
                'contractno'            => $model->contractno,
                'company_name'          => $model->company_name,
                'elevator_id'           => $model->elevator_id ? explode(',', $model->elevator_id) : [],
                'creator'               => $creatorName,
                'reason_for_purchase'   => $model->reason_for_purchase,
                'is_neworold'           => $model->is_neworold,
                'is_neworold_label'     => $model->is_neworold_label,
                // 新增欄位
                'qc_determination'      => $model->qc_determination,
                'is_urgent'             => (bool) $model->is_urgent,
                'urgent_reason'         => $model->urgent_reason,
                'urgent_attachments'    => FileResource::collection($model->urgent_attachments)->resolve(),
                'misc_facilityno'       => $model->misc_facilityno,
            ],
            'options' => [
                'contracts'  => $contracts,
                'companies'  => $companies,
                'inventory'  => $inventory,
                'facilities' => $facilities,
                'warehouses' => $warehouses,
            ],
            'detailItems' => $model->details->load(['subItems', 'attachments'])->map(function ($detail) {
                // 轉換明細項目為陣列格式，確保布爾值正確傳遞
                $detailArray = $detail->toArray();
                $detailArray['is_assembly'] = (bool) $detail->is_assembly;
                
                // 如果 total_sale 為 null，自動計算 sale_price * quantity
                if (is_null($detailArray['total_sale']) && !is_null($detailArray['sale_price']) && !is_null($detailArray['quantity'])) {
                    $detailArray['total_sale'] = $detailArray['sale_price'] * $detailArray['quantity'];
                }
                
                // 處理附件：使用 FileResource 返回附件資料
                $detailArray['attachments'] = FileResource::collection($detail->attachments)->resolve();
                
                // 如果有料號，從T8查詢完整資訊並格式化為 MaterialId - MaterialName
                if ($detail->item_code) {
                    $materialInfo = DB::connection('t8_online')
                        ->table('comMaterialGroup')
                        ->select('MaterialId', 'MaterialName')
                        ->where('MaterialId', $detail->item_code)
                        ->first();
                    
                    if ($materialInfo) {
                        $detailArray['item_code_display'] = $materialInfo->MaterialName;
                    }
                }
                
                // 如果有供應商，從T8查詢完整資訊並格式化為 (編號)名稱
                if ($detail->supplier) {
                    $supplierInfo = DB::connection('t8_online')
                        ->table('comSupplier as s')
                        ->leftJoin('comBusinessPartner as p', 'p.BizPartnerId', '=', 's.BizPartnerId')
                        ->select('s.BizPartnerId', 'p.BizPartnerName')
                        ->where('s.BizPartnerId', $detail->supplier)
                        ->first();
                    
                    if ($supplierInfo) {
                        $detailArray['supplier_display'] = "({$supplierInfo->BizPartnerId}){$supplierInfo->BizPartnerName}";
                    }
                }
                
                // 處理子項目
                if ($detail->subItems && $detail->subItems->count() > 0) {
                    $detailArray['sub_items'] = $detail->subItems->map(function ($subItem) {
                        $subItemArray = $subItem->toArray();
                        $subItemArray['is_assembly'] = (bool) $subItem->is_assembly;
                        
                        // 如果有料號，從T8查詢完整資訊並格式化為 料號 - 料號名稱
                        if ($subItem->item_name) {
                            $materialInfo = DB::connection('t8_online')
                                ->table('comMaterialGroup')
                                ->select('MaterialId', 'MaterialName')
                                ->where('MaterialId', $subItem->item_name)
                                ->first();
                            
                            if ($materialInfo) {
                                $subItemArray['item_name_display'] = "{$materialInfo->MaterialId} - {$materialInfo->MaterialName}";
                            }
                        }
                        return $subItemArray;
                    })->toArray();
                } else {
                    $detailArray['sub_items'] = [];
                }
                
                return $detailArray;
            })->toArray(),
            'canViewSupplier' => $canViewSupplier,
            'canEditSupplier' => $canEditSupplier,
            'isCompleted' => $isCompleted,
        ]);
    }

    /**
     * 統一搜尋 API（合約、公司、設備、物料）
     */
    public function search(Request $request)
    {
        $type = $request->input('type', '');
        $query = $request->input('q', '');
        $contractno = $request->input('contractno', ''); // 用於 facilities 的合約篩選
        $limit = $request->input('limit', 50);

        switch ($type) {
            case 'contracts':
                // 合約號搜尋：返回完整關聯資料（合約號、公司名稱、設備列表）
                $contractsFromContract = Contract::select('contractno', 'company')
                    ->whereNotNull('contractno')
                    ->when($query, fn($q) => $q->where('contractno', 'like', "%{$query}%"))
                    ->orderByDesc('contractno')
                    ->limit($limit)
                    ->get()
                    ->keyBy('contractno');

                $contractsFromWip = Wipwholestatus::select('contractno', 'custom as company')
                    ->whereNotNull('contractno')
                    ->when($query, fn($q) => $q->where('contractno', 'like', "%{$query}%"))
                    ->orderByDesc('contractno')
                    ->limit($limit)
                    ->get();

                foreach ($contractsFromWip as $wipItem) {
                    if (!empty($wipItem->contractno) && !$contractsFromContract->has($wipItem->contractno)) {
                        $contractsFromContract->put($wipItem->contractno, $wipItem);
                    }
                }

                $results = $contractsFromContract->values()->take($limit)->map(function($contract) {
                    // 查詢該合約下的所有設備
                    $facilities = $this->getFacilitiesByContract($contract->contractno);
                    
                    return [
                        'value' => $contract->contractno,
                        'text' => $contract->contractno,
                        'company' => $contract->company ?? '',
                        'facilities' => $facilities,
                    ];
                });
                break;

            case 'companies':
                // 公司名稱搜尋：返回該公司的合約和設備
                $results = Contract::select('company', 'contractno')
                    ->distinct()
                    ->whereNotNull('company')
                    ->when($query, fn($q) => $q->where('company', 'like', "%{$query}%"))
                    ->limit($limit)
                    ->get()
                    ->unique('company')
                    ->map(function($item) {
                        // 查詢該公司的所有合約
                        $contracts = Contract::where('company', $item->company)
                            ->pluck('contractno')
                            ->unique()
                            ->values()
                            ->toArray();
                        
                        // 查詢所有關聯設備
                        $facilities = collect();
                        foreach ($contracts as $contractno) {
                            $facilities = $facilities->merge($this->getFacilitiesByContract($contractno));
                        }
                        
                        return [
                            'value' => $item->company,
                            'text' => $item->company,
                            'contracts' => $contracts,
                            'facilities' => $facilities->unique()->values()->toArray(),
                        ];
                    });
                break;

            case 'facilities':
                // 設備號搜尋：返回該設備的合約和公司
                $facilities = collect();

                // 1. 從 wipwholestatus 查詢
                $wipFacilities = Wipwholestatus::select('facilityno', 'custom', 'contractno')
                    ->when($contractno, fn($q) => $q->where('contractno', $contractno))
                    ->when($query, fn($q) => $q->where('facilityno', 'like', "%{$query}%"))
                    ->whereNotNull('facilityno')
                    ->where('facilityno', '!=', '')
                    ->orderBy('facilityno')
                    ->limit($limit)
                    ->get()
                    ->map(fn($item) => [
                        'facilityno' => $item->facilityno,
                        'contractno' => $item->contractno,
                        'company' => $item->custom,
                        'source' => 'wip'
                    ]);

                $facilities = $facilities->merge($wipFacilities);

                // 2. 從 facility JOIN contract 查詢
                $facilityJoin = DB::connection('wms_old')
                    ->table('facility as f')
                    ->join('contract as c', 'f.contractno', '=', 'c.contractno')
                    ->select('f.facilityno', 'f.contractno', 'c.company', 'c.address', 'c.taxid', 'f.maintainance')
                    ->when($contractno, fn($q) => $q->where('f.contractno', $contractno))
                    ->when($query, fn($q) => $q->where('f.facilityno', 'like', "%{$query}%"))
                    ->limit($limit)
                    ->get()
                    ->map(fn($item) => [
                        'facilityno' => $item->facilityno,
                        'contractno' => $item->contractno,
                        'company' => $item->company,
                        'source' => 'facility'
                    ]);

                $facilities = $facilities->merge($facilityJoin);

                // 3. 從 T8 的 comMaterial 查詢 SQ/SR 料號（無合約和公司關聯）
                $sqsrMaterials = DB::connection('t8_online')
                    ->table('comMaterial')
                    ->select('MaterialId as facilityno')
                    ->where(function($q) {
                        $q->where('MaterialId', 'like', '%SQ%')
                          ->orWhere('MaterialId', 'like', '%SR%');
                    })
                    ->when($query, fn($q) => $q->where('MaterialId', 'like', "%{$query}%"))
                    ->groupBy('MaterialId')
                    ->limit($limit)
                    ->get()
                    ->map(fn($item) => [
                        'facilityno' => $item->facilityno,
                        'contractno' => null,
                        'company' => null,
                        'source' => 't8_sqsr'
                    ]);

                $facilities = $facilities->merge($sqsrMaterials);

                // 去重並轉換格式
                $results = $facilities
                    ->unique('facilityno')
                    ->take($limit)
                    ->map(fn($item) => [
                        'value' => $item['facilityno'],
                        'text' => $item['facilityno'],
                        'contractno' => $item['contractno'],
                        'company' => $item['company'],
                    ])
                    ->values();
                break;

            case 'inventory':
                // 物料搜尋
                $searchField = $request->input('search_field', 'both'); // 'code', 'name', or 'both'
                $results = DB::connection('t8_online')
                    ->table('comMaterialGroup as g')
                    ->leftJoin('comMaterialSales as s', 's.MaterialId', '=', 'g.MaterialId')
                    ->leftJoin('comUnit as u', 'u.UnitId', '=', 'g.UnitId')
                    ->select(
                        'g.MaterialId', 
                        'g.MaterialName', 
                        'g.MaterialSpec', 
                        'g.PictureNumber',
                        's.StandardPrice as quote',
                        'u.UnitName'
                    )
                    ->where('g.MaterialId', 'like', 'MX%')
                    ->when($query, function ($q) use ($query, $searchField) {
                        if ($searchField === 'code') {
                            // 只搜尋料號
                            $q->where('g.MaterialId', 'like', "%{$query}%");
                        } elseif ($searchField === 'name') {
                            // 只搜尋品名
                            $q->where('g.MaterialName', 'like', "%{$query}%");
                        } else {
                            // 預設：搜尋料號和品名
                            $q->where(function ($subQ) use ($query) {
                                $subQ->where('g.MaterialId', 'like', "%{$query}%")
                                     ->orWhere('g.MaterialName', 'like', "%{$query}%");
                            });
                        }
                    })
                    ->orderBy('g.MaterialName')
                    ->limit($limit)
                    ->get()
                    ->map(fn($inv) => [
                        'value' => $inv->MaterialId,
                        'text' => "{$inv->MaterialId} - {$inv->MaterialName}",
                        'material_name' => $inv->MaterialName, // 新增品名欄位
                        'unit' => $inv->UnitName,
                        'specification' => $inv->MaterialSpec,
                        'drawing_no' => $inv->PictureNumber,
                    ]);
                break;

            case 'suppliers':
                // 供應商搜尋
                $results = DB::connection('t8_online')
                    ->table('comSupplier as s')
                    ->leftJoin('comBusinessPartner as p', 'p.BizPartnerId', '=', 's.BizPartnerId')
                    ->select('s.BizPartnerId', 'p.BizPartnerName')
                    ->whereNotNull('s.BizPartnerId')
                    ->where('s.BizPartnerId', '<>', '')
                    ->when($query, function ($q) use ($query) {
                        $q->where(function ($subQ) use ($query) {
                            $subQ->where('s.BizPartnerId', 'like', "%{$query}%")
                                 ->orWhere('p.BizPartnerName', 'like', "%{$query}%");
                        });
                    })
                    ->orderBy('s.BizPartnerId')
                    ->limit($limit)
                    ->get()
                    ->map(fn($supplier) => [
                        'value' => $supplier->BizPartnerId,
                        'text' => "({$supplier->BizPartnerId}){$supplier->BizPartnerName}",
                    ]);
                break;

            default:
                return response()->json(['error' => 'Invalid type'], 400);
        }

        return response()->json($results);
    }

    /**
     * 根據合約號查詢所有關聯設備
     */
    private function getFacilitiesByContract($contractno)
    {
        $facilities = collect();

        // 從 wipwholestatus
        $wipFacilities = Wipwholestatus::select('facilityno')
            ->where('contractno', $contractno)
            ->whereNotNull('facilityno')
            ->where('facilityno', '!=', '')
            ->pluck('facilityno');
        $facilities = $facilities->merge($wipFacilities);

        // 從 facility
        $facilityItems = DB::connection('wms_old')
            ->table('facility')
            ->select('facilityno')
            ->where('contractno', $contractno)
            ->pluck('facilityno');
        $facilities = $facilities->merge($facilityItems);

        return $facilities->unique()->values()->toArray();
    }

    /**
     * 取得表單資料（改為空陣列，使用 AJAX 遠程搜尋）
     */
    protected function get_form_data($quotation_id = null)
    {
        return [
            'contracts'  => [],
            'companies'  => [],
            'inventory'  => [],
            'facilities' => [],
            'warehouses' => $this->getWarehouseOptions(),
            'isOverPrice' => $this->getIsOverPrice($quotation_id),
            'isSimpleItem' => $this->getIsSimpleItem($quotation_id),
            'is_design_dept' => $this->checkIsDesignDept($quotation_id),
        ];
    }

    /**
     * 取得倉庫選項 (共用方法)
     * 根據使用者 area_no 篩選：
     * - 如果使用者有 area_no，只能選擇相同 area_no 且非 null 的倉庫
     * - 如果使用者 area_no 為 null，則不限制選擇
     */
    private function getWarehouseOptions()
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
     * 儲存請購單
     */
    public function store(Request $request): JsonResponse
    {
        // 記錄接收到的資料以便除錯
        Log::info('PurchaseRequisition Store: Request Data', [
            'detail_count' => count($request->detail ?? []),
            'detail_sample' => isset($request->detail[0]) ? [
                'item_code' => $request->detail[0]['item_code'] ?? null,
                'attachments' => $request->detail[0]['attachments'] ?? null,
            ] : null,
        ]);

        // P社上海專用：驗證預定交貨日（21天規則）
        if ($request->is_neworold == 2) {
            $applicationDate = $request->application_date ?? now()->toDateString();
            $isUrgent = $request->is_urgent ? true : false;
            
            $deliveryDateError = $this->validateHeaderDeliveryDate(
                $request->delivery_date,
                $applicationDate,
                $isUrgent,
                $request->is_neworold
            );
            
            if ($deliveryDateError) {
                return response()->json([
                    'success' => false,
                    'message' => $deliveryDateError
                ], 422);
            }
        }
        
        return $this->storeApprovalForm($request, [
            'createModel' => function($request) {
                DB::beginTransaction();
                try {
                    $header = PurchaseRequisitionHeader::create([
                        'contractno'            => $request->contractno,
                        'company_name'          => $request->company_name ?? null,
                        'elevator_id'           => is_array($request->elevator_id) ? implode(',', $request->elevator_id) : null,
                        'creator'               => auth()->user()->account_id,
                        'reason_for_purchase'   => $request->reason_for_purchase,
                        'is_neworold'           => $request->is_neworold,
                        'status'                => 'pending',
                        // 新增欄位：只有 is_neworold = 2 時才儲存
                        'qc_determination'      => $request->is_neworold == 2 ? $request->qc_determination : null,
                        'is_urgent'             => $request->is_neworold == 2 ? ($request->is_urgent ? 1 : 0) : 0,
                        'urgent_reason'         => $request->is_neworold == 2 ? $request->urgent_reason : null,
                        'misc_facilityno'       => $request->is_neworold == 2 ? $request->misc_facilityno : null,
                    ]);

                    // 寫入明細
                    if ($request->has('detail') && is_array($request->detail)) {
                        foreach ($request->detail as $item) {
                            $detail = PurchaseRequisitionDetail::create([
                                'quotation_id'          => $header->id,
                                'item_code'             => $item['item_code'] ?? null,
                                'specification'         => $item['specification'] ?? null,
                                'corresponding_do'      => $item['corresponding_do'] ?? null,
                                'quantity'              => $item['quantity'] ?? 1,
                                'unit'                  => $item['unit'] ?? null,
                                'drawing_no'            => $item['drawing_no'] ?? null,
                                'drawing_version'       => $item['drawing_version'] ?? null,
                                'operation_type'        => $item['operation_type'] ?? null,
                                'warehouse'             => $item['warehouse'] ?? null,
                                'delivery_date'         => $item['delivery_date'] ?? null,
                                'notes'                 => $item['notes'] ?? null,
                                'supplier'              => $item['supplier'] ?? null,
                                'sale_price'            => $item['sale_price'] ?? null,
                                'total_sale'            => $item['total_sale'] ?? null,
                            ]);
                            
                            // 處理附件：使用 File::syncFiles
                            if (isset($item['attachments']) && is_array($item['attachments']) && !empty($item['attachments'])) {
                                File::syncFiles($detail, $item['attachments'], 'purchase_requisition', 'attachments');
                            }

                            // 寫入子項目
                            if (isset($item['sub_items']) && is_array($item['sub_items'])) {
                                foreach ($item['sub_items'] as $subItem) {
                                    PurchaseRequisitionSubItem::create([
                                        'quotation_id'      => $header->id,
                                        'parent_detail_id'  => $detail->id,
                                        'parent_item'       => $subItem['parent_item'] ?? $item['item_code'],
                                        'level'             => $subItem['level'] ?? 1,
                                        'item_name'         => $subItem['item_name'] ?? '',
                                        'specification'     => $subItem['specification'] ?? '',
                                        'quantity'          => $subItem['quantity'] ?? 1,
                                        'unit'              => $subItem['unit'] ?? '',
                                        'drawing_no'        => $subItem['drawing_no'] ?? '',
                                        'drawing_version'   => $subItem['drawing_version'] ?? '',
                                        'operation_type'    => $subItem['operation_type'] ?? '',
                                        'notes'             => $subItem['notes'] ?? '',
                                        'is_assembly'       => isset($subItem['is_assembly']) && $subItem['is_assembly'] ? 1 : 0,
                                    ]);
                                }
                            }
                        }
                    }

                    // 處理急件證明附件：使用 File::syncFiles
                    if ($request->is_neworold == 2 && isset($request->urgent_attachments) && is_array($request->urgent_attachments) && !empty($request->urgent_attachments)) {
                        File::syncFiles($header, $request->urgent_attachments, 'purchase_requisition', 'urgent_attachments');
                    }

                    DB::commit();
                    return $header;
                } catch (\Exception $e) {
                    DB::rollBack();
                    throw $e;
                }
            },
            'subject' => function($model, $request) {
                return self::FLOW_TITLE . '：'. $model->id . ' - ' . $request->company_name;
            },
        ]);
    }

    /**
     * 更新請購單
     */
    public function update(Request $request, $uuid): JsonResponse
    {
        // P社上海專用：驗證預定交貨日（21天規則）
        if ($request->is_neworold == 2) {
            // 取得申請日期（可能來自現有資料或請求）
            // 跨資料庫查詢：先從 wms 查 ApprovalRequest，再從 wms_old 查 Header
            $approvalRequest = ApprovalRequest::where('uuid', $uuid)->firstOrFail();
            $model = PurchaseRequisitionHeader::where('id', $approvalRequest->model_id)->firstOrFail();
            
            $applicationDate = $model->created_at ? $model->created_at->toDateString() : now()->toDateString();
            $isUrgent = $request->is_urgent ? true : false;
            
            $deliveryDateError = $this->validateHeaderDeliveryDate(
                $request->delivery_date,
                $applicationDate,
                $isUrgent,
                $request->is_neworold
            );
            
            if ($deliveryDateError) {
                return response()->json([
                    'success' => false,
                    'message' => $deliveryDateError
                ], 422);
            }
        }
        
        return $this->updateApprovalForm($request, $uuid, [
            'updateModel' => function($model, $request) {

                    // 注意：前端通過 disabled="!isStart" 控制，審核時不會提交 detail 數據
                    // 但在採購人員階段，如果前端有提交 detail 數據（包含用戶填寫的供應商和報價），則保存這些數據
                    
                    // 判斷是否為採購人員階段（在檢查 detail 之前先判斷）
                $approvalRequest = $model->approvalRequest;
                $isStart = false;
                $isPurchaserStep = false;
                if ($approvalRequest) {
                    $approvalRequest->load('currentStep');
                    $currentStepName = $approvalRequest->currentStep->step_name ?? '';
                    $isPurchaserStep = in_array($currentStepName, $this->purchasers);
                    $isStart = $approvalRequest->current_step === 'START';
                }
                    

                // ddd($request->all());
                DB::beginTransaction();
                try {
                    // 起草人才能更新階段
                    if($isStart){
                        // 更新 header 字段
                        $this->smartUpdate($model, $request, [
                            'company_name',
                            'reason_for_purchase',
                            'is_neworold',
                            'qc_determination',
                            'is_urgent',
                            'urgent_reason',
                            'misc_facilityno'
                        ]);

                        // 新增欄位：只有 is_neworold = 2 時才更新
                        if ($request->is_neworold == 2) {
                            $model->qc_determination = $request->qc_determination;
                            $model->is_urgent = $request->is_urgent ? 1 : 0;
                            $model->urgent_reason = $request->urgent_reason;
                            $model->misc_facilityno = $request->misc_facilityno;
                        } else {
                            // 如果改為非 2，清空這些欄位
                            $model->qc_determination = null;
                            $model->is_urgent = 0;
                            $model->urgent_reason = null;
                            $model->misc_facilityno = null;
                        }
                        $model->save();

                        // 更新電梯編號
                        if ($request->has('elevator_id')) {
                            $model->elevator_id = is_array($request->elevator_id) 
                                ? implode(',', $request->elevator_id) 
                                : $request->elevator_id;
                            $model->save();
                        }
                    }

               
                    if ($approvalRequest) {
                        // 載入 currentStep 關聯以訪問 step_name
                        $approvalRequest->load('currentStep');
                        
                        // 使用 currentStep 關聯獲取步驟名稱
                        $currentStepName = $approvalRequest->currentStep->step_name ?? '';
                        // 也可以使用 current_step 字段（字符串）作為備選
                        $currentStep = $approvalRequest->current_step ?? '';
                        
                        // 判斷是否為採購人員（使用 step_name 或 current_step 字段）
                        if (in_array($currentStepName, $this->purchasers)) {
                            $currentUserIds = $approvalRequest->currentUsers->pluck('user.account_id')->toArray();
                            
                            // 如果有當前簽核人員，記錄第一個作為採購人員
                            if (!empty($currentUserIds)) {
                                $model->purchaser = $currentUserIds[0];
                                $model->save();
                                
                                Log::info('記錄採購人員', [
                                    'quotation_id' => $model->id,
                                    'purchaser' => $currentUserIds[0],
                                    'step' => $currentStep,
                                    'step_name' => $currentStepName
                                ]);
                            }
                        }
                    }

                    // 更新明細數據
                
                    Log::info('檢查 detail 數據', [
                        'quotation_id' => $model->id,
                        'isPurchaserStep' => $isPurchaserStep,
                        'has_detail' => $request->has('detail'),
                        'detail_is_array' => is_array($request->detail),
                        'detail_count' => $request->has('detail') && is_array($request->detail) ? count($request->detail) : 0,
                    ]);
                    
                    if ($request->has('detail') && is_array($request->detail) && !empty($request->detail)) {
                        // 如果是採購人員階段，只更新供應商和報價
                        if ($isPurchaserStep) {
                            Log::info('進入採購人員階段更新邏輯', [
                                'quotation_id' => $model->id,
                                'detail_count' => count($request->detail),
                            ]);
                            
                            // 只更新已存在的明細項目的供應商和報價
                            $updatedCount = 0;
                            $skippedCount = 0;
                            
                            // 先取得所有明細項目，用於匹配
                            $allDetails = PurchaseRequisitionDetail::where('quotation_id', $model->id)
                                ->orderBy('id')
                                ->get();
                            
                            foreach ($request->detail as $index => $item) {
                                $detail = null;
                                
                                // 優先使用 id 查找
                                if (!empty($item['id'])) {
                                    $detail = $allDetails->firstWhere('id', $item['id']);
                                }
                                
                                // 如果沒有 id 或找不到，嘗試使用 item_code 查找
                                if (!$detail && !empty($item['item_code'])) {
                                    $detail = $allDetails->firstWhere('item_code', $item['item_code']);
                                    
                                    if ($detail) {
                                        Log::info('通過 item_code 找到明細項目', [
                                            'quotation_id' => $model->id,
                                            'item_code' => $item['item_code'],
                                            'detail_id' => $detail->id,
                                        ]);
                                    }
                                }
                                
                                // 如果還是找不到，嘗試使用索引匹配（最後的手段）
                                if (!$detail && isset($allDetails[$index])) {
                                    $detail = $allDetails[$index];
                                    Log::info('通過索引匹配明細項目', [
                                        'quotation_id' => $model->id,
                                        'index' => $index,
                                        'detail_id' => $detail->id,
                                        'item_code' => $detail->item_code,
                                    ]);
                                }
                                
                                if (!$detail) {
                                    $skippedCount++;
                                    Log::warning('找不到對應的明細項目', [
                                        'quotation_id' => $model->id,
                                        'index' => $index,
                                        'item' => $item,
                                        'total_details' => $allDetails->count(),
                                    ]);
                                    continue;
                                }
                                
                                // 更新供應商和報價（如果前端有提交）
                                if (isset($item['supplier'])) {
                                    $detail->supplier = $item['supplier'] ?: null;
                                }
                                if (isset($item['sale_price'])) {
                                    $detail->sale_price = $item['sale_price'] ?: null;
                                }
                                if (isset($item['total_sale'])) {
                                    $detail->total_sale = $item['total_sale'] ?: null;
                                }
                                $detail->updated_by = auth()->user()->account_id;
                                $detail->save();
                                
                                $updatedCount++;
                                
                                Log::info('採購人員階段更新供應商和報價', [
                                    'quotation_id' => $model->id,
                                    'detail_id' => $detail->id,
                                    'item_code' => $detail->item_code,
                                    'supplier' => $detail->supplier,
                                    'sale_price' => $detail->sale_price,
                                    'total_sale' => $detail->total_sale,
                                ]);
                            }
                            
                            Log::info('採購人員階段更新完成', [
                                'quotation_id' => $model->id,
                                'updated_count' => $updatedCount,
                                'skipped_count' => $skippedCount,
                            ]);

                            // 更新misc_facilityno
                            if($model->is_neworold == 2){
                                $model->misc_facilityno = $request->misc_facilityno;
                                $model->save();
                            }
                        } 
                       
                        if($isStart){
                            // 起草人階段，非採購人員階段，檢查是否至少有一個有效的明細（item_code 不為空）
                            $hasValidDetail = false;
                            foreach ($request->detail as $item) {
                                if (!empty($item['item_code'])) {
                                    $hasValidDetail = true;
                                    break;
                                }
                            }

                            // 只有在有有效明細時才重建數據
                            if ($hasValidDetail) {
                                // 非採購人員階段，正常刪除重建
                                PurchaseRequisitionDetail::where('quotation_id', $model->id)->delete();
                                PurchaseRequisitionSubItem::where('quotation_id', $model->id)->delete();
                                
                                foreach ($request->detail as $item) {
                                    // 跳過空的明細
                                    if (empty($item['item_code'])) {
                                        continue;
                                    }
                                    
                                    $detail = PurchaseRequisitionDetail::create([
                                        'quotation_id'          => $model->id,
                                        'item_code'             => $item['item_code'],
                                        'specification'         => $item['specification'] ?? null,
                                        'corresponding_do'      => $item['corresponding_do'] ?? null,
                                        'quantity'              => $item['quantity'] ?? 1,
                                        'unit'                  => $item['unit'] ?? null,
                                        'drawing_no'            => $item['drawing_no'] ?? null,
                                        'drawing_version'       => $item['drawing_version'] ?? null,
                                        'operation_type'        => $item['operation_type'] ?? null,
                                        'warehouse'             => $item['warehouse'] ?? null,
                                        'delivery_date'         => $item['delivery_date'] ?? null,
                                        'notes'                 => $item['notes'] ?? null,
                                        'supplier'              => $item['supplier'] ?? null,
                                        'sale_price'            => $item['sale_price'] ?? null,
                                        'total_sale'            => $item['total_sale'] ?? null,
                                    ]);

                                    // 處理附件：起草人階段為「刪除重建」，既有附件的 fileable 仍指向已刪明細，
                                    // 需先將既有附件 id 重新綁定到新明細，再讓 syncFiles 處理新上傳的 serverId
                                    if (isset($item['attachments']) && is_array($item['attachments'])) {
                                        $fileIds = $item['attachments'];
                                        $existingIds = array_values(array_filter(
                                            array_map(fn($v) => is_numeric($v) ? (int) $v : 0, $fileIds),
                                            fn($id) => $id > 0
                                        ));
                                        if (!empty($existingIds)) {
                                            FilesModel::whereIn('id', $existingIds)->update([
                                                'fileable_id'   => $detail->id,
                                                'fileable_type' => $detail->getMorphClass(),
                                            ]);
                                        }
                                        if (!empty($fileIds)) {
                                            File::syncFiles($detail, $fileIds, 'purchase_requisition', 'attachments');
                                        }
                                    }

                                    // 寫入子項目
                                    if (isset($item['sub_items']) && is_array($item['sub_items'])) {
                                        foreach ($item['sub_items'] as $subItem) {
                                            PurchaseRequisitionSubItem::create([
                                                'quotation_id'      => $model->id,
                                                'parent_detail_id'  => $detail->id,
                                                'parent_item'       => $subItem['parent_item'] ?? $item['item_code'],
                                                'level'             => $subItem['level'] ?? 1,
                                                'item_name'         => $subItem['item_name'] ?? '',
                                                'specification'     => $subItem['specification'] ?? '',
                                                'quantity'          => $subItem['quantity'] ?? 1,
                                                'unit'              => $subItem['unit'] ?? '',
                                                'drawing_no'        => $subItem['drawing_no'] ?? '',
                                                'drawing_version'   => $subItem['drawing_version'] ?? '',
                                                'operation_type'    => $subItem['operation_type'] ?? '',
                                                'notes'             => $subItem['notes'] ?? '',
                                                'is_assembly'       => isset($subItem['is_assembly']) && $subItem['is_assembly'] ? 1 : 0,
                                            ]);
                                        }
                                    }
                                }
                            }
                        }
                    }

                    // 處理急件證明附件：使用 File::syncFiles
                    if ($request->is_neworold == 2 && isset($request->urgent_attachments) && is_array($request->urgent_attachments)) {
                        File::syncFiles($model, $request->urgent_attachments, 'purchase_requisition', 'urgent_attachments');
                    }

                    DB::commit();
                } catch (\Exception $e) {
                    DB::rollBack();
                    throw $e;
                }
            },
            'onStep' => [
                'END' => function($model, $formData, $request) {
                    // P社上海請購單（is_neworold == 2）不自動創建採購單
                    if ($model->is_neworold == 2) {
                        Log::info('P社上海請購單，跳過自動創建採購單', [
                            'quotation_id' => $model->id,
                            'is_neworold' => $model->is_neworold
                        ]);
                        return;
                    }

                    Log::info('審批完成，自動創建採購單', [
                        'quotation_id' => $model->id,
                        'misc_facilityno' => $model->misc_facilityno
                    ]);

                    // 取得該請購單的所有明細
                    $purchaseRequisition = PurchaseRequisitionDetail::where('quotation_id', $model->id)->get();

                    if ($purchaseRequisition->isEmpty()) {
                        Log::warning('請購單沒有明細項目，跳過創建採購單', [
                            'quotation_id' => $model->id
                        ]);
                        return;
                    }

                    // 調用服務創建採購單（不提供 gpo_no，讓系統自動生成）
                    $purchaseOrderService = new PurchaseOrderService();
                    $user = auth()->user();
                    $misc_facilityno = $model->misc_facilityno;

                    $result = $purchaseOrderService->createPurchaseOrder(
                        $model->id,
                        $purchaseRequisition,
                        null,  // gpo_no 為 null，自動生成新單號
                        $user,
                        $misc_facilityno
                    );

                    if ($result['status'] === 'success') {
                        Log::info('自動創建採購單成功', [
                            'quotation_id' => $model->id,
                            'gpo_numbers' => $result['gpo_no']
                        ]);
                    } else {
                        Log::error('自動創建採購單失敗', [
                            'quotation_id' => $model->id,
                            'error' => $result['message']
                        ]);
                        // 不拋出異常，避免影響審批流程
                    }
                }
            ],
        ]);
    }

    /**
     * 更新明細的供應商和報價（採購人員專用）
     */
    public function updateSupplierAndPrice(Request $request, $uuid ): JsonResponse
    {
        try {
            // 驗證權限
            $user = auth()->user();
            // 獲取用戶角色
            $roles = $user->roles->pluck('name')->toArray();
            
            // 判斷是否可以查看（用戶角色是否在採購人員角色列表中或特殊權限角色列表中）
            $canViewSupplier = !empty(array_intersect($roles, $this->purchasers)) || 
                              !empty(array_intersect($roles, $this->specialRoles));
            
            if (!$canViewSupplier) {
                return response()->json([
                    'success' => false,
                    'message' => '您沒有權限執行此操作'
                ], 403);
            }

            // 查找審批請求
            $approvalRequest = ApprovalRequest::where('uuid', $uuid)->firstOrFail();
            $model = PurchaseRequisitionHeader::where('id', $approvalRequest->model_id)->firstOrFail();

            // 驗證當前步驟和用戶
            // 載入 currentStep 關聯以訪問 step_name
            // $approvalRequest->load('currentStep');
            // $currentStepName = $approvalRequest->currentStep->step_name ?? '';
            // $currentUserIds = $approvalRequest->currentUsers->pluck('user.account_id')->toArray();
            
            // if (!in_array($currentStepName, $this->purchasers)) {
            //     return response()->json([
            //         'success' => false,
            //         'message' => '當前步驟不允許修改供應商和報價'
            //     ], 403);
            // }

            // if (!in_array(auth()->user()->account_id, $currentUserIds)) {
            //     return response()->json([
            //         'success' => false,
            //         'message' => '您不是當前步驟的簽核人員'
            //     ], 403);
            // }

            // 驗證輸入
            $validated = $request->validate([
                'details' => 'required|array',
                'details.*.id' => 'required|integer',
                'details.*.supplier' => 'nullable|string|max:255',
                'details.*.sale_price' => 'nullable|numeric|min:0',
                'details.*.total_sale' => 'nullable|numeric|min:0',
            ]);

            DB::beginTransaction();
            
            // 更新明細
            foreach ($validated['details'] as $detailData) {
                $detail = PurchaseRequisitionDetail::where('id', $detailData['id'])
                    ->where('quotation_id', $model->id)
                    ->first();
                
                if ($detail) {
                    // 只更新非 null 的欄位
                    if (isset($detailData['supplier'])) {
                        $detail->supplier = $detailData['supplier'];
                    }
                    if (isset($detailData['sale_price'])) {
                        $detail->sale_price = $detailData['sale_price'];
                    }
                    if (isset($detailData['total_sale'])) {
                        $detail->total_sale = $detailData['total_sale'];
                    }
                    $detail->updated_by = auth()->user()->account_id;
                    $detail->save();
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => '供應商和報價更新成功'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => '更新失敗：' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 發送採購單到 T8 系統
     * @param Request $request
     * @param int $id 請購單ID
     * @return JsonResponse
     * @throws \Exception 失敗時拋出異常，讓 Flow 系統回滾簽核流程
     */
    public function postT8(Request $request, $id): JsonResponse
    {
        try {
            // 記錄請求參數（用於調試）
            Log::info('postT8 請求', [
                'id' => $id,
                'gpo_no' => $request->input('gpo_no'),
                'supplier' => $request->input('supplier'),
                'all_input' => $request->all()
            ]);

            // 確認請購單存在
            $header = PurchaseRequisitionHeader::find($id);
            if (!$header) {
                return response()->json([
                    'success' => false,
                    'message' => '請購單不存在'
                ], 404);
            }

            // 取得請求參數（用於更新操作）
            $gpo_no = $request->input('gpo_no');
            $supplier = $request->input('supplier');
            $isUpdate = !empty($gpo_no) && !empty($supplier);

            // 先取得該請購單的所有明細（用於調試）
            $allDetails = PurchaseRequisitionDetail::where('quotation_id', $id)->get();
            
            Log::info('postT8 查詢明細', [
                'quotation_id' => $id,
                'isUpdate' => $isUpdate,
                'supplier' => $supplier,
                'total_details_count' => $allDetails->count(),
                'all_suppliers' => $allDetails->pluck('supplier')->unique()->values()->toArray(),
                'all_details' => $allDetails->map(function($detail) {
                    return [
                        'id' => $detail->id,
                        'supplier' => $detail->supplier,
                        'item_code' => $detail->item_code,
                        'gpo_no' => $detail->gpo_no
                    ];
                })->toArray()
            ]);

            // 取得該請購單的明細
            $query = PurchaseRequisitionDetail::where('quotation_id', $id);
            
            // 如果是更新操作，只取得該供應商的明細
            if ($isUpdate) {
                // 使用 trim 處理可能的空格問題
                $supplier = trim($supplier);
                
                // 先嘗試精確匹配
                $query->where('supplier', $supplier);
            }
            
            $purchaseRequisition = $query->get();
            
            Log::info('postT8 查詢結果', [
                'quotation_id' => $id,
                'isUpdate' => $isUpdate,
                'supplier_filter' => $isUpdate ? $supplier : null,
                'result_count' => $purchaseRequisition->count(),
                'result_details' => $purchaseRequisition->map(function($detail) {
                    return [
                        'id' => $detail->id,
                        'supplier' => $detail->supplier,
                        'item_code' => $detail->item_code
                    ];
                })->toArray()
            ]);
            
            if ($purchaseRequisition->isEmpty()) {
                $message = $isUpdate 
                    ? '該供應商沒有明細項目，無法更新採購單' 
                    : '請購單沒有明細項目，無法創建採購單';
                
                // 如果是更新操作，提供更詳細的錯誤信息
                if ($isUpdate) {
                    $availableSuppliers = $allDetails->pluck('supplier')->filter()->unique()->values()->toArray();
                    $message .= '。可用供應商：' . (empty($availableSuppliers) ? '無' : implode(', ', $availableSuppliers));
                }
                
                return response()->json([
                    'success' => false,
                    'message' => $message
                ], 400);
            }

            // 調用服務創建或更新採購單
            $purchaseOrderService = new PurchaseOrderService();
            $user = auth()->user();
            $misc_facilityno = $request->input('misc_facilityno');
            
            Log::info('postT8 準備呼叫 createPurchaseOrder', [
                'quotation_id' => $id,
                'misc_facilityno' => $misc_facilityno,
                'misc_facilityno_type' => gettype($misc_facilityno),
            ]);
            
            $result = $purchaseOrderService->createPurchaseOrder($id, $purchaseRequisition, $gpo_no, $user, $misc_facilityno);

            // 如果創建/更新失敗，返回錯誤JSON響應
            if ($result['status'] !== 'success') {
                Log::warning($isUpdate ? '採購單更新失敗' : '採購單創建失敗', [
                    'quotation_id' => $id,
                    'gpo_no' => $gpo_no,
                    'supplier' => $supplier,
                    'error' => $result['message']
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => ($isUpdate ? '採購單更新失敗' : '採購單創建失敗') . '：' . $result['message']
                ], 400);
            }


        
        Log::info($isUpdate ? '採購單更新成功' : '採購單創建成功', [
            'quotation_id' => $id,
            'gpo_numbers' => $result['gpo_no'],
            'gpo_no' => $gpo_no,
            'supplier' => $supplier,
            'auth_check' => auth()->check(),
          
        ]);

            $message = $isUpdate 
                ? '採購單更新成功！'
                : '採購單創建成功！單號：' . implode(', ', $result['gpo_no']);

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'gpo_numbers' => $result['gpo_no']
                ]
            ]);
        } catch (\Exception $e) {
            // 捕獲所有異常並返回JSON響應
            Log::error('postT8 發生異常', [
                'quotation_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => '處理失敗：' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 檢查PurchaseRequisitionDetail內的品名是否包含指定關鍵字
     * 回傳是:1，不是為0
     * 
     * @param int $quotation_id 請購單ID
     * @return int 1 或 0
     */
    private function getIsSimpleItem($quotation_id)
    {
        // 定義指定關鍵字
        $keywords = ['安全鞋', '消耗品材料包', '南亞工業膠膜'];
        
        // 獲取該請購單的所有明細項目
        $details = PurchaseRequisitionDetail::where('quotation_id', $quotation_id)->get();
        
        // 如果沒有明細項目，返回 0
        if ($details->isEmpty()) {
            return 0;
        }
        
        $hasKeyword = false;
        
        // 遍歷所有明細項目
        foreach ($details as $detail) {
            // 從 T8 資料庫獲取物料品名
            $itemName = $this->getItemName($detail->item_code);
            
            Log::info('檢查品名是否包含關鍵字', [
                'quotation_id' => $quotation_id,
                'item_code' => $detail->item_code,
                'item_name' => $itemName,
            ]);
            
            // 檢查品名是否包含任何關鍵字
            foreach ($keywords as $keyword) {
                if (mb_strpos($itemName, $keyword) !== false) {
                    $hasKeyword = true;
                    Log::info('找到關鍵字', [
                        'item_code' => $detail->item_code,
                        'keyword' => $keyword,
                    ]);
                    break 2; // 跳出兩層循環（關鍵字循環和明細項目循環）
                }
            }
        }
        
        $result = $hasKeyword ? 1 : 0;
        Log::info('getIsSimpleItem 結果', [
            'quotation_id' => $quotation_id,
            'result' => $result,
        ]);
        
        return $result;
    }
    
       /**
     * 取得請購單明細是否超過100,000元 (共用方法)
     * PurchaseRequisitionDetail中只要其中一項sale_price * quantity > 100,000元，則返回true，否則返回false
     */
    private function getIsOverPrice($quotation_id)
    {
        $details = PurchaseRequisitionDetail::where('quotation_id', $quotation_id)->get();
        foreach ($details as $detail) {
            if ($detail->sale_price * $detail->quantity > 100000) {
                return 1;
            }
        }
        return 0;
    }

    // 確認申請人是否為設計部門，部門代碼A8022
    private function checkIsDesignDept($quotation_id)
    {
        $header = PurchaseRequisitionHeader::find($quotation_id);
        if (!$header) {
            return 0;
        }
        
        // 取得申請人的部門 ID（跨資料庫查詢鏈）
        // 1. $header (wms_old) -> creator 欄位 (account_id)
        // 2. getCreatorAttribute() 訪問器 -> User::on('wms') 查詢
        // 3. User (wms) -> getDeptIdAttribute() 訪問器
        // 4. User->person (t8) -> T8Person.dept_id
        $deptId = $header->creator?->dept_id;
        
        if (!$deptId) {
            return 0;
        }
        
        // 直接檢查部門代碼是否為 A8022
        if ($deptId === 'A8022') {
            return 1;
        }
        
        // 檢查是否在設計部門及其子部門中（考慮組織架構變動）
        // $designDeptIds = \App\Models\T8Department::getAllChildrenIdsByName('設計');
        // in_array($deptId, $designDeptIds) ? 1 : 0;
        return 0;
    }

    /**
     * 從 T8 資料庫獲取物料品名
     * 
     * @param string $itemCode 料號
     * @return string 品名（格式：品名 - 料號 - 規格）
     */
    private function getItemName($itemCode)
    {
        try {
            $result = DB::connection('t8_online')
                ->table('comMaterialGroup as g')
                ->leftJoin('comMaterialSales as s', 's.MaterialId', '=', 'g.MaterialId')
                ->select('g.MaterialId', 'g.MaterialName', 'g.MaterialSpec', 's.StandardPrice')
                ->where('g.MaterialId', $itemCode)
                ->first();
            
            if ($result) {
                // 如果有規格，則顯示品名+料號+規格，否則只顯示品名+料號
                if (!empty($result->MaterialSpec)) {
                    return $result->MaterialName . ' - ' . $result->MaterialId . ' - ' . $result->MaterialSpec;
                } else {
                    return $result->MaterialName . ' - ' . $result->MaterialId;
                }
            }
            
            return '未知物料'; // 如果找不到物料資訊
            
        } catch (\Exception $e) {
            // 錯誤處理
            Log::error("Error in getItemName: " . $e->getMessage());
            return '查詢錯誤';
        }
    }
    
    /**
     * 格式化檔案大小
     */
    protected function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= pow(1024, $pow);
        
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
    
    /**
     * 根據副檔名取得檔案類型圖示
     */
    protected function getFileTypeIcon($extension)
    {
        $icons = [
            'pdf' => 'fa-file-pdf text-red-500',
            'doc' => 'fa-file-word text-blue-500',
            'docx' => 'fa-file-word text-blue-500',
            'xls' => 'fa-file-excel text-green-500',
            'xlsx' => 'fa-file-excel text-green-500',
            'ppt' => 'fa-file-powerpoint text-orange-500',
            'pptx' => 'fa-file-powerpoint text-orange-500',
            'jpg' => 'fa-file-image text-purple-500',
            'jpeg' => 'fa-file-image text-purple-500',
            'png' => 'fa-file-image text-purple-500',
            'gif' => 'fa-file-image text-purple-500',
            'zip' => 'fa-file-archive text-yellow-500',
            'rar' => 'fa-file-archive text-yellow-500',
            '7z' => 'fa-file-archive text-yellow-500',
            'txt' => 'fa-file-alt text-gray-500',
        ];
        
        return $icons[$extension] ?? 'fa-file text-gray-500';
    }

    
    
    /**
     * 下載請購單附件
     */
    public function downloadAttachment($id, $filename)
    {
        // 驗證請購單存在
        $header = PurchaseRequisitionHeader::findOrFail($id);
        
        // 建構檔案路徑
        $filePath = "purchase_requisition/{$id}/{$filename}";
        
        // 檢查檔案是否存在
        if (!Storage::disk('local')->exists($filePath)) {
            abort(404, '檔案不存在');
        }
        
        // 取得檔案內容和 MIME 類型
        $file = Storage::disk('local')->get($filePath);
        $mimeType = Storage::disk('local')->mimeType($filePath);
        
        // 回傳檔案下載回應
        return response($file, 200)
            ->header('Content-Type', $mimeType)
            ->header('Content-Disposition', 'inline; filename="' . $filename . '"');
    }


    /**
     * 根據料號和單位取得最常往來的供應商和最低報價
     */
    public function getRecommendedSupplier(Request $request, ProcurementService $procurementService)
    {
        $validated = $request->validate([
            'item_code' => 'required|string',
            'unit' => 'nullable|string',
        ]);

        try {
            $result = $procurementService->getRecommendedSupplierByItemCode(
                $validated['item_code'],
                $validated['unit'] ?? null
            );

           

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '自動推薦供應商和報價失敗: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 匯出選中的明細到 Excel
     */
    public function exportExcel(Request $request)
    {
        // 先驗證基本欄位
        $validated = $request->validate([
            'quotation_id' => 'required|integer',
            'selected_items' => 'required|array|min:1',
            'selected_items.*' => 'integer',
        ]);

        // 查詢請購單以取得 is_neworold
        $quotation = PurchaseRequisitionHeader::findOrFail($validated['quotation_id']);
        
        // 如果是 P社上海（is_neworold = 2），則驗證 misc_facilityno
        $miscFacilityno = null;
        if ($quotation->is_neworold == 2) {
            $request->validate([
                'misc_facilityno' => 'required|string',
            ]);
            $miscFacilityno = $request->input('misc_facilityno');
        }

        try {
            $export = new \App\Exports\PurchaseRequisitionExport(
                $validated['quotation_id'],
                $validated['selected_items'],
                $miscFacilityno,
                auth()->user()
            );

            $result = $export->export();

            // 使用Laravel的download方法并添加额外headers确保中文文件名正确显示
            return response()->download(
                $result['path'], 
                $result['filename'],
                [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                ]
            )->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '匯出失敗: ' . $e->getMessage(),
            ], 500);
        }
    }
}
