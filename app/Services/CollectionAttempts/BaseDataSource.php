<?php

namespace App\Services\CollectionAttempts;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

abstract class BaseDataSource implements DataSourceInterface
{
    /**
     * SQL Server 參數限制，設定為安全值
     */
    protected const BATCH_SIZE = 1000;
    /**
     * 抽象方法：取得主要資料表配置
     */
    abstract protected function getTableConfig(): array;
    /**
     * 取得欄位配置並格式化為 camelCase 變數
     */
    protected function getFormattedConfig(): object
    {
        $config = $this->getTableConfig();

        return (object) [
            'billNo' => $config['bill_no'],
            'facilityNo' => $config['facility_no'],
            'stage' => $config['stage'],
            'payStage' => $config['pay_stage'] ?? null,
            'receivedDate' => $config['received_date'],
            'receivableDate' => $config['receivable_date'],
            'discountAmount' => $config['discount_amount'],
            'receivedAmount' => $config['received_amount'],
            't8Table' => $config['T8_table'],
            't8PersonId' => $config['T8_PersonId'],
            't8BillNo' => $config['T8_bill_no'] ?? $config['bill_no'],
            't8TypeId' => $config['T8_TypeId'],
            'table' => $config['table'],
            'writeOffBillCreatedAt' => $config['writeOffBill_created_at'] ?? '', // 應收(保養)核銷單建立日期
            'refund' => $config['refund'] ?? null, // 退購
        ];
    }
    /**
     * 共用的權限篩選邏輯
     */
    protected function applyPermissionFilters($data, $permissions): Collection
    {
        $collection = collect($data);

        if ($permissions['is_root'] || $permissions['can_review']) {
            return $collection;
        }

        if (empty($permissions['account_ids'])) {
            return collect(); // 無權限回傳空集合
        }

        // 支援 PersonId 或 營業員員編
        return $collection->filter(function ($item) use ($permissions) {
            // 支援不同結構
            $personId = null;

            if (isset($item->PersonId)) {
                $personId = $item->PersonId;
            } elseif (isset($item->營業員員編)) {
                $personId = $item->營業員員編;
            }

            return $personId && in_array($personId, $permissions['account_ids']);
        })->values();
    }
    /**
     * 共用的基本條件應用
     */
    protected function applyBaseConditions($query, $overTimes = null, $start = null, $end = null, $isMain = true)
    {
        $config = $this->getFormattedConfig();
        $query = $query->where('state', 1)
            ->whereNotNull($config->receivableDate)
            ->where($config->receivableDate, '!=', '0000-00-00')
            ->whereRaw("$config->receivableDate <= " . ($end ? "'$end'" : "CURDATE()"));
        // 如果有 refund 欄位,排除退購記錄
        if ($config->refund !== null) {
            $query->where($config->refund, 0);
        }
        // 催收明細才需要
        if ($overTimes !== null) { //可能是0
            $query->whereRaw("(IFNULL($config->discountAmount, 0) - IFNULL($config->receivedAmount, 0)) <> 0") // 催收明細不用印已收齊的，因為有幾率有負數故這樣寫
                ->whereRaw("GREATEST(TIMESTAMPDIFF(MONTH, $config->receivableDate, CURDATE()), 0) >= ?", [$overTimes]);
        }
        return ($isMain)
            ? $query->groupBy($config->billNo, $config->facilityNo, $config->stage, $config->receivedDate)
            : $query;
    }

    /**
     * 共用的主要查詢欄位
     *
     * @param string|null $start 區間開始日期 (例如: 2025-11-26)
     * @param string|null $end 區間結束日期 (例如: 2025-12-25)
     */
    protected function getSelectFields(string $start = null, string $end = null): array
    {
        $config = $this->getFormattedConfig();
        $fields = [
            "$config->billNo as 單據編號",
            "$config->facilityNo as 作番號",
            "$config->stage as 款別",
            "$config->receivedDate as 收款日期",
            /*
             * 計算應收率
             * 旨在催收0次
             * */
            //當月應收
            DB::raw("SUM(CASE
                WHEN $config->receivableDate BETWEEN " . ($start ? "'$start'" : "CURDATE()") . " AND " . ($end ? "'$end'" : "CURDATE()") . "
                THEN IFNULL($config->discountAmount, 0)
                ELSE 0
            END) AS currentReceivable"),
            //當月應收當月收回
            DB::raw("SUM(CASE
                WHEN $config->receivableDate BETWEEN " . ($start ? "'$start'" : "CURDATE()") . " AND " . ($end ? "'$end'" : "CURDATE()") . "
                    AND $config->receivedDate BETWEEN " . ($start ? "'$start'" : "CURDATE()") . " AND " . ($end ? "'$end'" : "CURDATE()") . "
                THEN IFNULL($config->receivedAmount, 0)
                ELSE 0
            END) AS currentReceived"),
            //當月產生催收：當月應收但當月未收回，會有沖銷問題明明本月應收本月前已收的情況，這邊直接當沒收到
            DB::raw("SUM(CASE
                WHEN $config->receivableDate BETWEEN " . ($start ? "'$start'" : "CURDATE()") . " AND " . ($end ? "'$end'" : "CURDATE()") . "
                THEN IFNULL($config->discountAmount, 0) -
                     CASE WHEN $config->receivedDate BETWEEN " . ($start ? "'$start'" : "CURDATE()") . " AND " . ($end ? "'$end'" : "CURDATE()") . "
                          THEN IFNULL($config->receivedAmount, 0)
                          ELSE 0
                     END
                ELSE 0
            END) AS currentCollection"),

            /*
             * 計算催收率
             * 旨在催收大於0次
             * */
            //非當月應收：$start前的催收且$start前未收回
            DB::raw("SUM(CASE
                WHEN $config->receivableDate < " . ($start ? "'$start'" : "CURDATE()") . "
                THEN IFNULL($config->discountAmount, 0) -
                     CASE WHEN $config->receivedDate < " . ($start ? "'$start'" : "CURDATE()") . "
                          THEN IFNULL($config->receivedAmount, 0)
                          ELSE 0
                     END
                ELSE 0
            END) AS receivable"),
            //非當月應收當月收回：$start前的催收本月收回
            DB::raw("SUM(CASE
                WHEN $config->receivableDate < " . ($start ? "'$start'" : "CURDATE()") . "
                    AND $config->receivedDate BETWEEN " . ($start ? "'$start'" : "CURDATE()") . " AND " . ($end ? "'$end'" : "CURDATE()") . "
                THEN IFNULL($config->receivedAmount, 0)
                ELSE 0
            END) AS received"),
            //催收：$start前的催收且當月未收回
            DB::raw("SUM(CASE
                WHEN $config->receivableDate < " . ($start ? "'$start'" : "CURDATE()") . "
                THEN IFNULL($config->discountAmount, 0) -
                     CASE WHEN $config->receivedDate <= " . ($end ? "'$end'" : "CURDATE()") . "
                          THEN IFNULL($config->receivedAmount, 0)
                          ELSE 0
                     END
                ELSE 0
            END) AS collection"),

            // 催收0次：當月產生催收，會有沖銷問題明明本月應收本月前已收的情況，這邊直接當沒收到
            DB::raw("SUM(CASE
                WHEN GREATEST(TIMESTAMPDIFF(MONTH, $config->receivableDate, " . ($end ? "'$end'" : "CURDATE()") . "), 0) = 0
                THEN IFNULL($config->discountAmount, 0) -
                     CASE WHEN $config->receivedDate BETWEEN " . ($start ? "'$start'" : "CURDATE()") . " AND " . ($end ? "'$end'" : "CURDATE()") . "
                          THEN IFNULL($config->receivedAmount, 0)
                          ELSE 0
                     END
                ELSE 0
            END) AS attempt_0"),
            // 催收1次
            DB::raw("SUM(CASE
                WHEN GREATEST(TIMESTAMPDIFF(MONTH, $config->receivableDate, " . ($end ? "'$end'" : "CURDATE()") . "), 0) = 1
                THEN (IFNULL($config->discountAmount, 0) -
                     CASE WHEN $config->receivedDate <= " . ($end ? "'$end'" : "CURDATE()") . "
                          THEN IFNULL($config->receivedAmount, 0)
                          ELSE 0
                     END)
                ELSE 0
            END) AS attempt_1"),
            // 催收2次
            DB::raw("SUM(CASE
                WHEN GREATEST(TIMESTAMPDIFF(MONTH, $config->receivableDate, " . ($end ? "'$end'" : "CURDATE()") . "), 0) = 2
                THEN (IFNULL($config->discountAmount, 0) -
                     CASE WHEN $config->receivedDate <= " . ($end ? "'$end'" : "CURDATE()") . "
                          THEN IFNULL($config->receivedAmount, 0)
                          ELSE 0
                     END)
                ELSE 0
            END) AS attempt_2"),
            // 催收3次
            DB::raw("SUM(CASE
                WHEN GREATEST(TIMESTAMPDIFF(MONTH, $config->receivableDate, " . ($end ? "'$end'" : "CURDATE()") . "), 0) = 3
                THEN (IFNULL($config->discountAmount, 0) -
                     CASE WHEN $config->receivedDate <= " . ($end ? "'$end'" : "CURDATE()") . "
                          THEN IFNULL($config->receivedAmount, 0)
                          ELSE 0
                     END)
                ELSE 0
            END) AS attempt_3"),
            // 催收4次
            DB::raw("SUM(CASE
                WHEN GREATEST(TIMESTAMPDIFF(MONTH, $config->receivableDate, " . ($end ? "'$end'" : "CURDATE()") . "), 0) = 4
                THEN (IFNULL($config->discountAmount, 0) -
                     CASE WHEN $config->receivedDate <= " . ($end ? "'$end'" : "CURDATE()") . "
                          THEN IFNULL($config->receivedAmount, 0)
                          ELSE 0
                     END)
                ELSE 0
            END) AS attempt_4"),
            // 催收5次
            DB::raw("SUM(CASE
                WHEN GREATEST(TIMESTAMPDIFF(MONTH, $config->receivableDate, " . ($end ? "'$end'" : "CURDATE()") . "), 0) = 5
                THEN (IFNULL($config->discountAmount, 0) -
                     CASE WHEN $config->receivedDate <= " . ($end ? "'$end'" : "CURDATE()") . "
                          THEN IFNULL($config->receivedAmount, 0)
                          ELSE 0
                     END)
                ELSE 0
            END) AS attempt_5"),
            // 催收6次以上
            DB::raw("SUM(CASE
                WHEN GREATEST(TIMESTAMPDIFF(MONTH, $config->receivableDate, " . ($end ? "'$end'" : "CURDATE()") . "), 0) >= 6
                THEN (IFNULL($config->discountAmount, 0) -
                     CASE WHEN $config->receivedDate <= " . ($end ? "'$end'" : "CURDATE()") . "
                          THEN IFNULL($config->receivedAmount, 0)
                          ELSE 0
                     END)
                ELSE 0
            END) AS attempt_6_plus"),
        ];
        return $fields;
    }

    /**
     * 共用的詳細查詢欄位：只有汰改用到，因為新梯、保養、維修的欄位都不同
     *  保留此寫法以供未來重構資料結構用
     */
    protected function getDetailSelectFields(): array
    {
        $config = $this->getFormattedConfig();

        // 回傳前過濾null
        return array_values(array_filter([
            "$config->billNo as 單據編號",
            "$config->facilityNo as 作番號",
            $config->payStage ? "$config->payStage as 款別" : null,
            "$config->receivableDate as 應收日期",
            "$config->discountAmount as 應收金額",
            "$config->receivedDate as 已收日期",
            "$config->receivedAmount as 已收金額",
            DB::raw("(IFNULL($config->discountAmount, 0) - IFNULL($config->receivedAmount, 0)) as 催收金額"),
            DB::raw("GREATEST(TIMESTAMPDIFF(MONTH, $config->receivableDate, CURDATE()), 0) as 催收次數"),
        ]));
    }
    /**
     * 取得合約到人員的對應關係（使用分批處理）
     */
    protected function getContractPersonMap($dbWMS): array
    {
        $config = $this->getFormattedConfig();
        // 先取得所有維修相關的單據編號
        $billNumbers = $dbWMS->table($config->table)
            ->where('state', 1)
            ->whereNotNull($config->receivableDate)
            ->where($config->receivableDate, '!=', '0000-00-00')
            ->whereRaw("$config->receivableDate < CURDATE()")
            ->pluck($config->billNo)
            ->unique()
            ->toArray();

        if (empty($billNumbers)) {
            return [];
        }

        // 分批處理避免參數過多
        $contractMap = [];
        $dbT8 = DB::connection('t8_online');
        foreach (array_chunk($billNumbers, self::BATCH_SIZE) as $batch) {
            $contracts = $dbT8->table($config->t8Table)
                ->select($config->t8BillNo, $config->t8PersonId)
                ->whereIn('BillNo', $batch)
                ->where('TypeId', $config->t8TypeId)
                ->whereIn('CurrentState', [2, 4])
                ->get();

            foreach ($contracts as $contract) {
                $contractMap[$contract->BillNo] = $contract->{$config->t8PersonId};
            }
        }

        return $contractMap;
    }
    /**
     * 添加人員資訊並重新分組
     */
    protected function addPersonInfoAndRegroup($rawData, $contractPersonMap): Collection
    {
        $personGroups = [];

        foreach ($rawData as $item) {
            $personId = $contractPersonMap[$item->單據編號] ?? null;

            if (!$personId) {
                continue; // 跳過沒有人員資訊的資料
            }

            if (!isset($personGroups[$personId])) {
                $personGroups[$personId] =  (object)[
                    'PersonId' => $personId,
                    'attempt_0' => 0,
                    'attempt_1' => 0,
                    'attempt_2' => 0,
                    'attempt_3' => 0,
                    'attempt_4' => 0,
                    'attempt_5' => 0,
                    'attempt_6_plus' => 0,
                    'currentReceivable' => 0,
                    'currentReceived' => 0,
                    'currentCollection' => 0,
                    'receivable' => 0,
                    'received' => 0,
                    'collection' => 0,
                ];
            }

            // 累加各項金額
            $personGroups[$personId]->attempt_0 += $item->attempt_0;
            $personGroups[$personId]->attempt_1 += $item->attempt_1;
            $personGroups[$personId]->attempt_2 += $item->attempt_2;
            $personGroups[$personId]->attempt_3 += $item->attempt_3;
            $personGroups[$personId]->attempt_4 += $item->attempt_4;
            $personGroups[$personId]->attempt_5 += $item->attempt_5;
            $personGroups[$personId]->attempt_6_plus += $item->attempt_6_plus;
            $personGroups[$personId]->currentReceivable += $item->currentReceivable;
            $personGroups[$personId]->currentReceived += $item->currentReceived;
            $personGroups[$personId]->currentCollection += $item->currentCollection;
            $personGroups[$personId]->receivable += $item->receivable;
            $personGroups[$personId]->received += $item->received;
            $personGroups[$personId]->collection += $item->collection;
        }
        return collect(array_values($personGroups));
    }

    /**
     * 為明細資料添加人員資訊（使用分批處理）
     */
    protected function addPersonInfoToDetailData($rawData, $contractPersonMap)
    {
        // 取得所有需要的人員ID和單據編號
        $personIds = [];

        foreach ($rawData as $item) {
            $personId = $contractPersonMap[$item->單據編號] ?? null;
            if ($personId) {
                $personIds[] = $personId;
            }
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

        // 為每筆資料添加人員資訊
        return $rawData->map(function ($item) use ($contractPersonMap, $personNames) {
            $personId = $contractPersonMap[$item->單據編號] ?? null;
            $item->營業員員編 = $personId;
            $item->營業員 = $personNames[$personId] ?? '';
            return $item;
        });
    }
    // 提供合約、作番、款別計算該筆催收次數
    public function calculateOverTimes($dbWMS, $BillNo, $facilityNo, $condition, $rowIndex = null)
    {
        // 取得當前實例的資料表配置
        $config = $this->getFormattedConfig();
        // 保養、汰改沒有款別
        if ($config->table == 'account_receivable_maintainance' || $config->table == 'account_receivable_renovate'){
            $query = $dbWMS->table($config->table)
                ->selectRaw("IFNULL(GREATEST(TIMESTAMPDIFF(MONTH, $config->receivableDate, $config->receivedDate), 0), 0) as overTimes")
//                ->addSelect('rowcode')
                ->where($config->billNo, $BillNo)
                ->when($facilityNo, function ($q) use ($config, $facilityNo) {
                    $q->where($config->facilityNo, $facilityNo);
                })
                ->where($config->writeOffBillCreatedAt, $condition)
                ->orderBy('rowcode');  // 按 WMS 的 rowcode 排序

            if ($rowIndex !== null) {
                // 保養多對多:取得特定位置的記錄
                $results = $query->get();

                // 如果 rowIndex 超出範圍,回傳預設值
                if (!isset($results[$rowIndex])) {
                    return (object)[
                        'overTimes' => 0,
                        'rowcode' => null,
                    ];
                }

                return $results[$rowIndex];
            } else {
                // 汰改一對多:回傳全部
                return $query->get()->pluck('overTimes');
            }
        }else {
            $query = $dbWMS->table($config->table)
                ->selectRaw("IFNULL(GREATEST(TIMESTAMPDIFF(MONTH, $config->receivableDate, $config->receivedDate), 0), 0) as overTimes")
                ->where($config->billNo, $BillNo)
                ->where($config->facilityNo, $facilityNo)
                ->where($config->stage, $condition);
        }
//        ddd($query->toRawSql());
        return $query->pluck('overTimes');
    }
}
