<?php

namespace App\Services\CollectionAttempts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
class RepairDataSource extends BaseDataSource
{
    protected function getTableConfig(): array
    {
        return [
            'table' => 'account_receivable_repair',
            'bill_no' => 'BillNo',
            'facility_no' => 'CU_MaterialId',
            'stage' => 'RowCode', //維修沒有款別
            'received_date' => 'received_date',
            'receivable_date' => 'receivable_date',
            'discount_amount' => 'discount_amount',
            'received_amount' => 'received_amount',
            'T8_table' => 'salSalesOrder',
            'T8_PersonId' => 'CU_PersonId',
            'T8_TypeId' => 'SP',
        ];
    }

    public function getMainQuery($dbWMS, $permissions, $start = null, $end = null): Builder|Collection
    {
        $config = $this->getTableConfig();

        // 先取得合約資訊的對應關係
        $contractPersonMap = $this->getContractPersonMap($dbWMS);

        $query = $dbWMS->table("{$config['table']}")->select($this->getSelectFields($start, $end));
        $rawData = $this->applyBaseConditions($query, null, $start, $end)->get();
        // 添加人員資訊並重新分組
        return $this->applyPermissionFilters($this->addPersonInfoAndRegroup($rawData, $contractPersonMap), $permissions);
    }
    public function getDetailQuery($dbWMS, $permissions, $overTimes = 0, $start = null, $end = null): Builder|Collection
    {
        $config = $this->getTableConfig();
        // 先取得合約到人員的對應關係 (和 getMainQuery 一樣的邏輯)
        $contractPersonMap = $this->getContractPersonMap($dbWMS);
        $query = $dbWMS->table("{$config['table']}")->select($this->getDetailSelectFields());
        $rawData = $this->applyBaseConditions($query, $overTimes, $start, $end, false)->get();
        // 添加人員資訊和營業員姓名
        return $this->applyPermissionFilters(collect($this->addPersonInfoToDetailData($rawData, $contractPersonMap)), $permissions);
    }

    /**
     * 為明細資料添加人員資訊（使用分批處理）
     */
    protected function addPersonInfoToDetailData($rawData, $contractPersonMap)
    {
        // 取得所有需要的人員ID和單據編號
        $personIds = [];
        $billNumbers = [];

        foreach ($rawData as $item) {
            $personId = $contractPersonMap[$item->單據編號] ?? null;
            if ($personId) {
                $personIds[] = $personId;
            }
            $billNumbers[] = $item->單據編號;
        }

        // 分批查詢人員姓名
        $personNames = [];
        if (!empty($personIds)) {
            $uniquePersonIds = array_unique($personIds);

            foreach (array_chunk($uniquePersonIds, self::BATCH_SIZE) as $batch) {
                $personData = DB::table('t8_person')
                    ->select('person_id', 'person_name')
                    ->whereIn('person_id', $batch)
                    ->get();

                foreach ($personData as $person) {
                    $personNames[$person->person_id] = $person->person_name;
                }
            }
        }

        // 查詢款別資訊
        $invoiceNames = $this->getInvoiceNames($billNumbers);

        // 為每筆資料添加人員資訊
        return $rawData->map(function ($item) use ($contractPersonMap, $personNames, $invoiceNames) {
            $personId = $contractPersonMap[$item->單據編號] ?? null;

            $item->營業員員編 = $personId;
            $item->營業員 = $personNames[$personId] ?? '';
            $item->款別 = $invoiceNames[$item->單據編號] ?? '';

            return $item;
        });
    }

    /**
     * 取得單據對應的款別資訊（使用分批處理）
     */
    private function getInvoiceNames($billNumbers): array
    {
        if (empty($billNumbers)) {
            return [];
        }

        $dbT8 = DB::connection('t8_online');
        $invoiceMap = [];

        // 分批處理避免參數過多
        foreach (array_chunk($billNumbers, self::BATCH_SIZE) as $batch) {
            $invoiceData = $dbT8->table('arSellInvoiceMaterial as InvMat')
                ->leftJoin('arSellInvoice as Inv', 'Inv.BillNo', '=', 'InvMat.BillNo')
                ->leftJoin('arSellInvoiceDetail as Detail', 'Detail.BillNo', '=', 'Inv.BillNo')
                ->leftJoin('arCheckBillDetail as CheckDetail', function($join) {
                    $join->on('CheckDetail.BillNo', '=', 'InvMat.FromBillNo')
                         ->on('CheckDetail.RowCode', '=', 'InvMat.FromRowCode');
                })
                ->leftJoin('salSalesOrderDetail as SaleDetail', function($join) {
                    $join->on('SaleDetail.BillNo', '=', 'CheckDetail.FromSalSalesOrder')
                         ->on('SaleDetail.RowCode', '=', 'CheckDetail.FromSalSalesCode');
                })
                ->select('SaleDetail.BillNo', 'Detail.InvoiceName')
                ->whereIn('SaleDetail.BillNo', $batch)
                ->whereIn('Inv.CurrentState', [2, 4])
                ->groupBy('SaleDetail.BillNo', 'Detail.InvoiceName')
                ->get();

            // 處理這批資料
            foreach ($invoiceData as $item) {
                $billNo = $item->BillNo;
                $invoiceName = $item->InvoiceName;

                if (!isset($invoiceMap[$billNo])) {
                    $invoiceMap[$billNo] = [];
                }

                if ($invoiceName && !in_array($invoiceName, $invoiceMap[$billNo])) {
                    $invoiceMap[$billNo][] = $invoiceName;
                }
            }
        }

        // 將多個款別用逗號連接
        return array_map(function ($invoiceNames) {
            return implode('、', $invoiceNames);
        }, $invoiceMap);
    }
}
