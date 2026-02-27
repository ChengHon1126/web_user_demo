<?php

namespace App\Services\CollectionAttempts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class NewDataSource extends BaseDataSource
{
    protected function getTableConfig(): array
    {
        return [
            'table' => 'account_receivable',
            'bill_no' => 'contract_no',
            'facility_no' => 'facility_no',
            'stage' => 'stage',
            'pay_stage' => 'PayStage',
            'received_date' => 'received_date',
            'receivable_date' => 'receivable_date',
            'discount_amount' => 'real_amount',
            'received_amount' => 'received_check_budget',
            'refund' => 'refund',
            'T8_table' => 'salSalesOrder',
            'T8_bill_no' => 'BillNo',
            'T8_PersonId' => 'CU_PersonId',
            'T8_TypeId' => 'SO',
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
}
