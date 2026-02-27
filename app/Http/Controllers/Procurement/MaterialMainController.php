<?php
/*
    部品主檔
    @author Eric
    @date 2025-01-XX
*/

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use App\Models\T8\ComMaterialGroup;
use App\Models\T8\ComMaterialPurchases;
use App\Models\T8\ComMaterial;
use App\Models\T8\ComGroupPerson;
use App\Models\T8\ComSupplier;
use App\Models\T8\ComBusinessPartner;
use App\Models\WMS\PurchaseRequisitionDetail;
use App\Actions\Common\T8;

class MaterialMainController extends Controller implements HasMiddleware
{

    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.12001.view',    only: ['index']),
        ];
    }

    //列表
    public function index()
    {
        return view("partials.table", [
            'title' => '產品主檔',
            'stitle' => '產品主檔',
            'main' => 'procurement',
            'sub' => 'product',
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
        $data = DB::connection('t8_online')
            ->table('ComMaterial as m')
            ->leftJoin('ComMaterialGroup as mg', 'm.MaterialId', '=', 'mg.MaterialId')
            ->leftJoin('ComMaterialCategory as mc', 'm.MaterialCategoryId', '=', 'mc.MaterialCategoryId')
            ->select(
                'mc.MaterialCategoryName as 產品種類',
                'm.MaterialId as 料號',
                'mg.MaterialName as 產品名稱',
                'mg.MaterialSpec as 產品規格'
            )
            ->get();

        return response()->json($data);
    }

    //詳情
    public function show($materialId)
    {
        $materialGroup = ComMaterialGroup::where('MaterialId', $materialId)->first();

        if (!$materialGroup) {
            abort(404, '找不到該產品資料');
        }

        // 數值格式處理
        $materialGroup->Volume = $this->formatDecimal($materialGroup->Volume);
        $materialGroup->Weight = $this->formatDecimal($materialGroup->Weight);

        // 將單位 ID 轉換為中文名稱（格式：unitName(unitId)）
        if ($materialGroup->UnitId) {
            $unitInfo = DB::connection('t8_online')
                ->table('comUnit')
                ->where('UnitId', $materialGroup->UnitId)
                ->first();
            $materialGroup->UnitIdDisplay = $unitInfo
                ? "{$unitInfo->UnitName}({$materialGroup->UnitId})"
                : $materialGroup->UnitId;
        } else {
            $materialGroup->UnitIdDisplay = '';
        }

        // 格式化日期（CreateTime 和 LastOperateTime 是整数，需要转换为字符串）
        $createTime = null;
        if ($materialGroup->CreateTime) {
            $createTimeStr = (string)$materialGroup->CreateTime;
            $createTime = T8::formatDate(substr($createTimeStr, 0, 8));
        }

        $lastOperateTime = null;
        if ($materialGroup->LastOperateTime) {
            $lastOperateTimeStr = (string)$materialGroup->LastOperateTime;
            $lastOperateTime = T8::formatDate(substr($lastOperateTimeStr, 0, 8));
        }

        // 獲取創建人和最後修改人姓名
        $creatorName = null;
        $lastOperatorName = null;

        if ($materialGroup->CreatorId) {
            $creator = ComGroupPerson::where('PersonId', $materialGroup->CreatorId)->first();
            $creatorName = $creator->PersonName ?? $materialGroup->CreatorId;
        }

        if ($materialGroup->LastOperatorId) {
            $lastOperator = ComGroupPerson::where('PersonId', $materialGroup->LastOperatorId)->first();
            $lastOperatorName = $lastOperator->PersonName ?? $materialGroup->LastOperatorId;
        }

        // 取得採購資料
        $purchasesTable = (new ComMaterialPurchases())->getTable();
        $purchases = ComMaterialPurchases::query()
            ->from($purchasesTable . ' as mp')
            ->leftJoin('ComTaxNo as tax', 'mp.TaxId', '=', 'tax.TaxId')
            ->where('mp.MaterialId', $materialId)
            ->select(
                'mp.CurrId',
                'mp.TaxId',
                'tax.TaxRate',
                'mp.StandPrice',
                'mp.MostPurPrice',
                'mp.FetchPriceSource',
                'mp.FetchTempPrice',
                'mp.PresentRate',
                'mp.PurLittle',
                'mp.SUnitId',
                'mp.SupplyId',
                'mp.IsPriceWithTax'
            )
            ->get()
            ->map(function ($item) {
                $item->IsPriceWithTaxLabel = ($item->IsPriceWithTax == 1 || $item->IsPriceWithTax === true) ? '是' : '否';
                $item->TaxRate = $this->formatDecimal($item->TaxRate);
                $item->StandPrice = $this->formatDecimal($item->StandPrice);
                $item->MostPurPrice = $this->formatDecimal($item->MostPurPrice);
                $item->FetchTempPrice = $this->formatDecimal($item->FetchTempPrice);
                $item->PresentRate = $this->formatDecimal($item->PresentRate);
                $item->PurLittle = $this->formatDecimal($item->PurLittle);

                // 將交易單位 ID 轉換為中文名稱（格式：unitName(unitId)）
                if ($item->SUnitId) {
                    $unitInfo = DB::connection('t8_online')
                        ->table('comUnit')
                        ->where('UnitId', $item->SUnitId)
                        ->first();
                    $item->SUnitIdDisplay = $unitInfo
                        ? "{$unitInfo->UnitName}({$item->SUnitId})"
                        : $item->SUnitId;
                } else {
                    $item->SUnitIdDisplay = '';
                }

                return $item;
            });

        // 獲取產品狀態名稱（如果有狀態表）
        $materialUsedStateName = null;
        if ($materialGroup->MaterialUsedStateId) {
            $state = DB::connection('t8_online')
                ->table('ComMaterialUsedState')
                ->where('MaterialUsedStateId', $materialGroup->MaterialUsedStateId)
                ->first();
            $materialUsedStateName = $state->MaterialUsedStateName ?? $materialGroup->MaterialUsedStateId;
        }

        // 取得報價過的供應商（從請購單明細中統計）
        // 查詢該料號在請購單明細中有報價的供應商，並統計報價次數
        $supplierQuotes = PurchaseRequisitionDetail::where('item_code', $materialId)
            ->whereNotNull('supplier')
            ->whereNotNull('sale_price')
            ->whereNotNull('gpo_no')
            ->where('sale_price', '>', 0)
            ->select('supplier', DB::raw('COUNT(DISTINCT id) as quote_count'))
            ->groupBy('supplier')
            ->orderBy('quote_count', 'desc')
            ->get();

        // 取得供應商ID列表
        $supplierIds = $supplierQuotes->pluck('supplier')->toArray();

        // 從T8查詢供應商名稱
        $suppliers = collect();
        if (!empty($supplierIds)) {
            $supplierInfos = ComSupplier::with('businessPartner')
                ->whereIn('BizPartnerId', $supplierIds)
                ->get()
                ->map(function ($supplier) {
                    return (object)[
                        'BizPartnerId' => $supplier->BizPartnerId,
                        'BizPartnerName' => $supplier->businessPartner->BizPartnerName ?? '',
                        'CurrId' => $supplier->CurrId,
                    ];
                })
                ->keyBy('BizPartnerId');

            // 合併報價次數和供應商資訊
            $suppliers = $supplierQuotes->map(function ($quote) use ($supplierInfos) {
                $supplierInfo = $supplierInfos->get($quote->supplier);
                return (object)[
                    'BizPartnerId' => $quote->supplier,
                    'BizPartnerName' => $supplierInfo->BizPartnerName ?? $quote->supplier,
                    'CurrId' => $supplierInfo->CurrId ?? null,
                    'QuoteCount' => $quote->quote_count,
                ];
            });
        }

        // 取得報價歷史（所有報價記錄，按報價金額由小到大排序）
        $quoteHistory = PurchaseRequisitionDetail::where('item_code', $materialId)
            ->whereNotNull('supplier')
            ->whereNotNull('sale_price')
            ->whereNotNull('gpo_no')
            ->where('sale_price', '>', 0)
            ->select('supplier', 'sale_price', 'unit', 'quantity', 'id')
            ->orderBy('sale_price', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        // 取得報價歷史中的供應商ID列表
        $quoteHistorySupplierIds = $quoteHistory->pluck('supplier')->unique()->toArray();

        // 從T8查詢供應商名稱和幣別
        $quoteHistorySuppliers = collect();
        if (!empty($quoteHistorySupplierIds)) {
            $quoteHistorySupplierInfos = ComSupplier::with('businessPartner')
                ->whereIn('BizPartnerId', $quoteHistorySupplierIds)
                ->get()
                ->map(function ($supplier) {
                    return (object)[
                        'BizPartnerId' => $supplier->BizPartnerId,
                        'BizPartnerName' => $supplier->businessPartner->BizPartnerName ?? '',
                        'CurrId' => $supplier->CurrId,
                    ];
                })
                ->keyBy('BizPartnerId');

            // 取得所有單位 ID，批量查詢單位中文名稱
            $unitIds = $quoteHistory->pluck('unit')->filter()->unique()->toArray();
            $unitMap = [];
            if (!empty($unitIds)) {
                $units = DB::connection('t8_online')
                    ->table('comUnit')
                    ->whereIn('UnitId', $unitIds)
                    ->get()
                    ->keyBy('UnitId');

                foreach ($unitIds as $unitId) {
                    $unitInfo = $units->get($unitId);
                    if ($unitInfo) {
                        $unitMap[$unitId] = "{$unitInfo->UnitName}({$unitId})";
                    } else {
                        $unitMap[$unitId] = $unitId;
                    }
                }
            }

            // 合併報價歷史和供應商資訊
            $quoteHistorySuppliers = $quoteHistory->map(function ($quote) use ($quoteHistorySupplierInfos, $unitMap) {
                $supplierInfo = $quoteHistorySupplierInfos->get($quote->supplier);

                // 取得單位顯示名稱（格式：unitName(unitId)）
                $unitDisplay = '';
                if ($quote->unit) {
                    $unitDisplay = $unitMap[$quote->unit] ?? $quote->unit;
                }

                return (object)[
                    'BizPartnerId' => $quote->supplier,
                    'BizPartnerName' => $supplierInfo->BizPartnerName ?? $quote->supplier,
                    'Unit' => $unitDisplay,
                    'Quantity' => $quote->quantity ?? '',
                    'SalePrice' => $this->formatDecimal($quote->sale_price),
                    'CurrId' => $supplierInfo->CurrId ?? null,
                ];
            });
        }

        return view('pages.procurement.material_main.material_main-detail', [
            'materialGroup' => $materialGroup,
            'createTime' => $createTime,
            'lastOperateTime' => $lastOperateTime,
            'creatorName' => $creatorName,
            'lastOperatorName' => $lastOperatorName,
            'materialUsedStateName' => $materialUsedStateName,
            'purchases' => $purchases,
            'suppliers' => $suppliers,
            'quoteHistory' => $quoteHistorySuppliers,
        ]);
    }

    private function formatDecimal($value)
    {
        if ($value === null || $value === '') {
            return $value;
        }

        $number = (float)$value;

        if ($number == 0) {
            return '0';
        }

        $formatted = rtrim(rtrim(sprintf('%.8f', $number), '0'), '.');

        return $formatted === '' ? '0' : $formatted;
    }
}
