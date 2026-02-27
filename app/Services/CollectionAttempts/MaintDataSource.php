<?php

namespace App\Services\CollectionAttempts;

use Illuminate\Support\Facades\DB;

class MaintDataSource extends BaseDataSource
{
    protected function getTableConfig(): array
    {
        return [
            'table' => 'account_receivable_maintainance',
            'bill_no' => 'BillNo',
            'facility_no' => 'facility_no',
            'stage' => 'FeeTypeId', //保養沒有款別
            'received_date' => 'received_date',
            'receivable_date' => 'CU_EstPayDate',
            'discount_amount' => 'discount_SPrice',
            'received_amount' => 'received_amount',
            'T8_table' => 'salIncomeApplyMaster',
            'T8_PersonId' => 'CU_PersonId',
            'T8_TypeId' => 'RAS',
            'writeOffBill_created_at' => 'writeOffBill_created_at',
        ];
    }

    public function getMainQuery($dbWMS, $permissions, $start = null, $end = null)
    {
        $config = $this->getTableConfig();
        // 先取得合約資訊的對應關係
        $contractPersonMap = $this->getContractPersonMap($dbWMS);

        $query = $dbWMS->table("{$config['table']}")->select($this->getSelectFields($start, $end));
        $rawData = $this->applyBaseConditions($query, null, $start, $end)->get();
        // 添加人員資訊並重新分組
        return $this->applyPermissionFilters($this->addPersonInfoAndRegroup($rawData, $contractPersonMap), $permissions);
    }

    public function getDetailQuery($dbWMS, $permissions, $overTimes = 0, $start = null, $end = null)
    {
        $config = $this->getTableConfig();
        // 先取得合約到人員的對應關係 (和 getMainQuery 一樣的邏輯)
        $contractPersonMap = $this->getContractPersonMap($dbWMS);
        $fields = $this->getDetailSelectFields();
        $fields[] = DB::raw("CASE
                WHEN FeeTypeId IN ('A40003', 'A40004', 'A40005', 'A40006', 'A40007', 'A40011', 'A40012', 'A40013', 'A40014', 'A40015', 'A40016', 'A40017', 'A40018', 'A40020', 'A40021', 'A40022')
                THEN CASE FeeTypeId
                    WHEN 'A40003' THEN '月繳'
                    WHEN 'A40004' THEN '雙月繳'
                    WHEN 'A40005' THEN '半年繳'
                    WHEN 'A40006' THEN '年繳'
                    WHEN 'A40007' THEN '季繳'
                    WHEN 'A40011' THEN '三期'
                    WHEN 'A40012' THEN '五期'
                    WHEN 'A40013' THEN '16期'
                    WHEN 'A40014' THEN '18期'
                    WHEN 'A40015' THEN '36期'
                    WHEN 'A40016' THEN '24期'
                    WHEN 'A40017' THEN '17期'
                    WHEN 'A40018' THEN '10期'
                    WHEN 'A40020' THEN '8期'
                    WHEN 'A40021' THEN '13期'
                    WHEN 'A40022' THEN '7期'
                    ELSE FeeTypeId END
                ELSE FeeTypeId END as 款別");
        $query = $dbWMS->table("{$config['table']} as a")->select($fields);
        $rawData = $this->applyBaseConditions($query, $overTimes, $start, $end, false)->get();
        // 添加人員資訊和營業員姓名
        return $this->applyPermissionFilters(collect($this->addPersonInfoToDetailData($rawData, $contractPersonMap)), $permissions);
    }
}
