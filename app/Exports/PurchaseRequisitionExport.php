<?php
namespace App\Exports;

use App\Models\WMS\PurchaseRequisitionHeader;
use App\Models\WMS\PurchaseRequisitionDetail;
use App\Models\WMS\PurchaseRequisitionSubItem;
use App\Models\WMS\Wipwholestatus;
use App\Models\WMS\Warehouse;
use App\Models\T8\T8Person;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PurchaseRequisitionExport
{
    protected $quotationId;
    protected $selectedItems;
    protected $miscFacilityno;
    protected $user;
    
    public function __construct($quotationId, $selectedItems = [], $miscFacilityno = null, $user = null)
    {
        $this->quotationId = $quotationId;
        $this->selectedItems = $selectedItems;
        $this->miscFacilityno = $miscFacilityno;
        $this->user = $user;
    }
    
    /**
     * 執行匯出
     */
    public function export()
    {
      
        // 查詢請購單主表資料
        $quotation = PurchaseRequisitionHeader::with(['creatorUser', 'approvalRequest.logs'])
            ->findOrFail($this->quotationId);
        
        // 查詢選中的明細項目
        $details = PurchaseRequisitionDetail::whereIn('id', $this->selectedItems)
            ->where('quotation_id', $this->quotationId)
            ->orderBy('id')
            ->get();
        
        // 查詢所有子項目
        $subItems = PurchaseRequisitionSubItem::whereIn('parent_detail_id', $this->selectedItems)
            ->orderBy('parent_detail_id')
            ->orderBy('level')
            ->get()
            ->groupBy('parent_detail_id');

        // 依照請購單的is_neworold區分模板類別，2:PLTF上海請購模板, 其他:國內請購模板
        $isNewOrOld = $quotation->is_neworold;
        if ($isNewOrOld == 2) {
            // 使用PLTF上海請購模板
            $templatePath = resource_path('templates/Procurement/quotation_PLTF.xlsx');
            $reader = IOFactory::createReader('Xlsx');
            $spreadsheet = $reader->load($templatePath);
            $sheet = $spreadsheet->getActiveSheet();

                         // 填充表頭資訊
             $this->fillHeader_PLTF($sheet, $quotation, $details->first());
        
            // 填充明細項目
            $this->fillDetails_PLTF($sheet, $details, $subItems);
        }else{
            // 載入國內模板
            $templatePath = resource_path('templates/Procurement/quotation.xlsx');
            $reader = IOFactory::createReader('Xlsx');
            $spreadsheet = $reader->load($templatePath);
            $sheet = $spreadsheet->getActiveSheet();

                    // 填充表頭資訊
            $this->fillHeader($sheet, $quotation, $details->first());
            
            // 填充明細項目
            $this->fillDetails($sheet, $details, $subItems);
        
        }
        
   
        

        
        // 統一使用英文檔名
        if ($isNewOrOld == 2) {
            // P社上海：使用 misc_facilityno 作為檔名
            $filename = ($this->miscFacilityno ?: 'PLTF') . '_' . $quotation->id . '_' . date('YmdHis') . '.xlsx';
        } else {
            // 國內：使用請購單號
            $filename = 'purchase_order_' . $quotation->id . '_' . date('YmdHis') . '.xlsx';
        }
        $tempPath = storage_path('app/temp/' . $filename);
        
        // 確保目錄存在
        if (!file_exists(storage_path('app/temp'))) {
            mkdir(storage_path('app/temp'), 0755, true);
        }
        
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);
        
        return [
            'path' => $tempPath,
            'filename' => $filename
        ];
    }
    
    /**
     * 填充表頭資訊
     */
    protected function fillHeader($sheet, $quotation, $firstDetail)
    {
        // 請購日
        $sheet->setCellValue('C8', $quotation->created_at?->format('Y-m-d'));
        
        // 需求日（交貨日期）
        if ($firstDetail && $firstDetail->delivery_date) {
            $sheet->setCellValue('C9', $firstDetail->delivery_date);
        }
        
        // 查詢電梯資料
        if ($firstDetail && $firstDetail->corresponding_do) {
            $elevator = Wipwholestatus::where('facilityno', $firstDetail->corresponding_do)
                ->select([
                    'custom',
                    DB::raw("CONCAT(facility_kind, '-', numberofpassenger, '-', weight, '-', numberofstop, '/', numberoffloor, '-', opentype, speed) as spec")
                ])
                ->first();
            
            if ($elevator) {
                $sheet->setCellValue('M9', $elevator->spec); // 機種人乘
            }
        }
        
        // 請購單號
        $sheet->setCellValue('M10', $quotation->id);
        
        // 採購單號
        if ($firstDetail && $firstDetail->gpo_no) {
            $sheet->setCellValue('M11', $firstDetail->gpo_no);
        }
        
        // 簽核人員
        $approver = $quotation->approvalRequest?->logs()
            ->where('action', 'approved')
            ->orderBy('created_at')
            ->first();
        
        if ($approver && $approver->user) {
            $sheet->setCellValue('L41', $approver->user->name);
        }
        
        // 申請人
        if ($quotation->creator) {
            $sheet->setCellValue('N41', $quotation->creator->name);
        }
    }

     
    /**
     * 填充表頭資訊(PLTF上海請購模板)
     */
    protected function fillHeader_PLTF($sheet, $quotation, $firstDetail)
    {
        // 請購日
        $sheet->setCellValue('C7', now()->format('Y-m-d'));
        
        // 需求日（交貨日期）
        if ($firstDetail && $firstDetail->delivery_date) {
            $deliveryDate = \Carbon\Carbon::parse($firstDetail->delivery_date)->format('Y-m-d');
            $sheet->setCellValue('C8', $deliveryDate);
        }
        
        // 請購單號
        // $sheet->setCellValue('M10', $quotation->id);
        
        // 採購單號
        // if ($firstDetail && $firstDetail->gpo_no) {
        //     $sheet->setCellValue('M11', $firstDetail->gpo_no);
        // }
        
        // 簽核人員
        \Log::info('PurchaseRequisitionExport fillHeader_PLTF - user:', [
            'user' => $this->user,
            'user_type' => gettype($this->user),
            'user_name' => $this->user ? $this->user->name : null,
        ]);
        
        if ($this->user) {
            $sheet->setCellValue('J28', $this->user->name);
        }
        
        // 申請人
        if ($quotation->creator) {
            $sheet->setCellValue('K7', $quotation->creator->name);
        }

    }

    
    /**
     * 填充明細項目
     */
    protected function fillDetails($sheet, $details, $subItems)
    {
        $maxRows = 20;
        $startingRow = 14;
        $currentRow = $startingRow;
        
        // 計算需要的總行數
        $totalRows = 0;
        foreach ($details as $detail) {
            $totalRows++; // 主項目
            if (isset($subItems[$detail->id])) {
                $totalRows += $subItems[$detail->id]->count(); // 子項目
            }
        }
        
        // 如果超過預設行數，插入新行
        if ($totalRows > $maxRows) {
            $rowsToInsert = $totalRows - $maxRows;
            $sheet->insertNewRowBefore(33, $rowsToInsert);
        }
        
        // 填充每個明細項目
        foreach ($details as $index => $detail) {
            // 查詢物料資訊
            $inventory = DB::connection('t8_online')
                ->table('comMaterialGroup')
                ->where('MaterialId', $detail->item_code)
                ->first();
            
            // 填充主項目
            $sheet->setCellValue('A' . $currentRow, $index + 1);
            $sheet->setCellValue('B' . $currentRow, $inventory ? $inventory->MaterialId : $detail->item_code);
            $sheet->setCellValue('E' . $currentRow, $inventory->MaterialName ?? '');
            $sheet->setCellValue('F' . $currentRow, $detail->drawing_no);
            $sheet->setCellValue('H' . $currentRow, $detail->drawing_version);
            $sheet->setCellValue('I' . $currentRow, $detail->operation_type);
            $sheet->setCellValue('J' . $currentRow, $detail->specification ?? $inventory->MaterialSpec ?? '');
            $sheet->setCellValue('N' . $currentRow, $detail->quantity);
            $sheet->setCellValue('O' . $currentRow, $detail->unit);
            $sheet->setCellValue('P' . $currentRow, $detail->notes);
            $sheet->setCellValue('R' . $currentRow, $detail->corresponding_do);
            
            // 查詢對應電梯的客戶
            if ($detail->corresponding_do) {
                $elevatorCustom = $this->getElevatorCustom($detail->corresponding_do);
                $sheet->setCellValue('S' . $currentRow, $elevatorCustom ?? '');
            }
            
            $sheet->setCellValue('T' . $currentRow, $detail->is_assembly ? 'Y' : 'N');
            
            // 設置主項目樣式（粗體）
            $sheet->getStyle('A' . $currentRow . ':N' . $currentRow)
                ->getFont()
                ->setBold(true);
            
            $currentRow++;
            
            // 填充子項目
            if (isset($subItems[$detail->id])) {
                foreach ($subItems[$detail->id] as $subItem) {
                    // 使用 parent_item 欄位作為料號，查詢物料資訊
                    $itemNameDisplay = $subItem->item_name;
                    if (!empty($subItem->parent_item)) {
                        $subInventory = DB::connection('t8_online')
                            ->table('comMaterialGroup')
                            ->where('MaterialId', $subItem->parent_item)
                            ->first();
                        
                        if ($subInventory) {
                            $itemNameDisplay = $subInventory->MaterialName ?? $subItem->item_name;
                        }
                    }

                    // $sheet->setCellValue('A' . $currentRow, $sub_item['level']);
                    // $sheet->setCellValue('B' . $currentRow, $sub_item['item_name']);
                    // $sheet->setCellValue('E' . $currentRow, $sub_item['drawing_no']);
                    // $sheet->setCellValue('G' . $currentRow, $sub_item['drawing_version']);
                    // $sheet->setCellValue('H' . $currentRow, $sub_item['operation_type']);
                    // $sheet->setCellValue('I' . $currentRow, $sub_item['specification']);
                    // $sheet->setCellValue('M' . $currentRow, $sub_item['quantity']);
                    // $sheet->setCellValue('N' . $currentRow, $sub_item['unit']);
                    // $sheet->setCellValue('O' . $currentRow, $sub_item['notes']);
                    // $sheet->setCellValue('R' . $currentRow, $sub_item['is_assembly'] == 0 ? 'N' : 'Y');
                    
                    $sheet->setCellValue('A' . $currentRow, $subItem->level);
                    $sheet->setCellValue('B' . $currentRow, $subItem->parent_item);
                    $sheet->setCellValue('E' . $currentRow, $itemNameDisplay);
                    $sheet->setCellValue('F' . $currentRow, $subItem->drawing_no);
                    $sheet->setCellValue('H' . $currentRow, $subItem->drawing_version);
                    $sheet->setCellValue('I' . $currentRow, $subItem->operation_type);
                    $sheet->setCellValue('J' . $currentRow, $subItem->specification);
                    $sheet->setCellValue('N' . $currentRow, $subItem->quantity);
                    $sheet->setCellValue('O' . $currentRow, $subItem->unit);
                    $sheet->setCellValue('P' . $currentRow, $subItem->notes);
                    $sheet->setCellValue('R' . $currentRow, $detail->corresponding_do); // 作番編號（繼承主項目）
                    $sheet->setCellValue('T' . $currentRow, $subItem->is_assembly ? 'Y' : 'N'); // 是否組立

                    // 查詢對應電梯的客戶
                    if ($detail->corresponding_do) {
                        $elevatorCustom = $this->getElevatorCustom($detail->corresponding_do);
                        $sheet->setCellValue('S' . $currentRow, $elevatorCustom ?? '');
                    }
                    
                    // 設置子項目樣式（斜體和縮排）
                    $sheet->getStyle('A' . $currentRow . ':N' . $currentRow)
                        ->getFont()
                        ->setItalic(true);
                    $sheet->getStyle('A' . $currentRow)
                        ->getAlignment()
                        ->setIndent(2);
                    
                    $currentRow++;
                }
            }
        }
        
        // 更新公式（如果資料超過預設行數）
        if ($totalRows > $maxRows) {
            $lastDataRow = $currentRow - 1;
            $taxRow = $currentRow;
            $totalRow = $currentRow + 1;
            
            // 營業稅公式
            $sheet->setCellValue('K' . $taxRow, "=SUM(K12:K{$lastDataRow})*0.05");
            
            // 總價公式
            $sheet->setCellValue('K' . $totalRow, "=ROUND(SUM(K12:K{$lastDataRow}), 0)");
        }
    }

        /**
     * 填充明細項目(PLTF上海請購模板)
     */
    protected function fillDetails_PLTF($sheet, $details, $subItems)
    {
        $maxRows = 20;
        $startingRow = 13;
        $currentRow = $startingRow;
        
        // 計算需要的總行數
        $totalRows = 0;
        foreach ($details as $detail) {
            $totalRows++; // 主項目
            if (isset($subItems[$detail->id])) {
                $totalRows += $subItems[$detail->id]->count(); // 子項目
            }
        }
        
        // 如果超過預設行數，插入新行
        if ($totalRows > $maxRows) {
            $rowsToInsert = $totalRows - $maxRows;
            $sheet->insertNewRowBefore(33, $rowsToInsert);
        }

         // 填入K8，判斷倉庫details內每個warehouse，如果每一項都相同就填入
        $warehouses = $details->pluck('warehouse')->unique();
        if ($warehouses->count() === 1) {
            $warehouse_id = $warehouses->first();
            // 透過倉庫代碼取得倉庫名稱
            $warehouseRecord = Warehouse::where('warehouse_id', $warehouse_id)->first();
            $warehouse_display = $warehouseRecord ? $warehouseRecord->name . " ({$warehouse_id})" : $warehouse_id;
            $sheet->setCellValue('K8', $warehouse_display);
        } else {
            // 否則填入不同的倉庫但不能重複，以,分隔
            // $warehouseNames = [];
            // foreach ($warehouses as $warehouse_id) {
            //     $warehouseRecord = Warehouse::where('warehouse_id', $warehouse_id)->first();
            //     $warehouse_display = $warehouseRecord ? $warehouseRecord->name . " ({$warehouse_id})" : $warehouse_id;
            //     $warehouseNames[] = $warehouse_display;
            // }
            // $warehouse_display = implode(', ', $warehouseNames);
            $warehouse_display = '多倉';
            $sheet->setCellValue('K8', $warehouse_display);
        }

        
        // 填充每個明細項目
        foreach ($details as $index => $detail) {
            // 查詢物料資訊
            $inventory = DB::connection('t8_online')
                ->table('comMaterialGroup')
                ->where('MaterialId', $detail->item_code)
                ->first();
            
            // 填充主項目
            $sheet->setCellValue('A' . $currentRow, $index + 1);
            $sheet->setCellValue('J' . $currentRow, $inventory ? $inventory->MaterialId : $detail->item_code);
            $sheet->setCellValue('B' . $currentRow, $inventory->MaterialName ?? '');

            $sheet->setCellValue('E' . $currentRow, $detail->specification ?? $inventory->MaterialSpec ?? '');
            $sheet->setCellValue('I' . $currentRow, $detail->quantity);
          
            
       
            // 填充子項目
            if (isset($subItems[$detail->id])) {
                foreach ($subItems[$detail->id] as $subItem) {
                    // 使用 parent_item 欄位作為料號，查詢物料資訊
                    $itemNameDisplay = $subItem->item_name;
                    if (!empty($subItem->parent_item)) {
                        $subInventory = DB::connection('t8_online')
                            ->table('comMaterialGroup')
                            ->where('MaterialId', $subItem->parent_item)
                            ->first();
                        
                        if ($subInventory) {
                            $itemNameDisplay = $subInventory->MaterialName ?? $subItem->item_name;
                        }
                    }

                
                    
                    $sheet->setCellValue('A' . $currentRow, $subItem->level);
                    $sheet->setCellValue('J' . $currentRow, $subItem->parent_item);
                    $sheet->setCellValue('B' . $currentRow, $itemNameDisplay);
                    $sheet->setCellValue('E' . $currentRow, $subItem->specification);
                    $sheet->setCellValue('I' . $currentRow, $subItem->quantity);
       
            
                 
                    // 設置子項目樣式（斜體和縮排）
                    $sheet->getStyle('A' . $currentRow . ':N' . $currentRow)
                        ->getFont()
                        ->setItalic(true);
                    $sheet->getStyle('A' . $currentRow)
                        ->getAlignment()
                        ->setIndent(2);
                    
                    $currentRow++;
                }
            }
            
            $currentRow++;
        }
        
        // 更新公式（如果資料超過預設行數）
        if ($totalRows > $maxRows) {
            $lastDataRow = $currentRow - 1;
            $taxRow = $currentRow;
            $totalRow = $currentRow + 1;
            
            // 營業稅公式
            $sheet->setCellValue('K' . $taxRow, "=SUM(K12:K{$lastDataRow})*0.05");
            
            // 總價公式
            $sheet->setCellValue('K' . $totalRow, "=ROUND(SUM(K12:K{$lastDataRow}), 0)");
        }
    }
    
    /**
     * 查詢電梯客戶資訊
     * 如果找不到 custom，則繼續從其他來源查找
     * 
     * @param string $facilityno 電梯編號
     * @return string|null 客戶名稱
     */
    protected function getElevatorCustom($facilityno)
    {
        // 首先從 Wipwholestatus 查詢 custom
        $custom = Wipwholestatus::where('facilityno', $facilityno)
            ->value('custom');
        
        // 如果 custom 為空或 null，則繼續查找
        if (empty($custom)) {
            // 從 facility 表查詢 contractno
            $facilityResult = DB::connection('wms_old')
                ->table('facility')
                ->where('facilityno', $facilityno)
                ->value('contractno');
            
            if (!empty($facilityResult)) {
                $contractno = $facilityResult;
                
                // 從 contract_b_signed_back 表查詢 company
                $contractResult = DB::connection('wms_old')
                    ->table('contract_b_signed_back')
                    ->where('contract_no', $contractno)
                    ->value('company');
                
                if (!empty($contractResult)) {
                    return $contractResult;
                }
            }
            
            // 如果還是找不到，從 comMaterialGroup 表查詢
            $materialResult = DB::connection('t8_online')
                ->table('comMaterialGroup')
                ->leftJoin('comMaterialSales', 'comMaterialSales.MaterialId', '=', 'comMaterialGroup.MaterialId')
                ->where('comMaterialGroup.MaterialId', $facilityno)
                ->where(function($query) {
                    $query->where('comMaterialGroup.MaterialId', 'LIKE', '%SQ%')
                         ->orWhere('comMaterialGroup.MaterialId', 'LIKE', '%SR%');
                })
                ->value('comMaterialGroup.MaterialName');
            
            if (!empty($materialResult)) {
                return $materialResult;
            }
        }
        
        return $custom;
    }
}
