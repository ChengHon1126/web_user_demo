<?php

namespace App\Services;

use App\Actions\Common\T8;
use App\Models\T8\ComFeeType;
use App\Models\WMS\CustomerMaster;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Exception;

class NewT8Service
{
    protected $t8Connection;

    public function __construct()
    {
        $this->t8Connection = DB::connection('t8_online');
    }

    /**
     * 主要插入方法
     */
    public function insert(array $data, array $facilityNumbers, string $customerNo, string $userId): array
    {
        // 解析輸入資料
        $parsedData = $this->parseInputData($data, $customerNo, $userId);
        // 驗證必要資料
        $this->validateData($parsedData, $facilityNumbers);

        // 檢查是否已存在
        if ($this->checkExistingContract($parsedData['contractno'], $parsedData['user_id'])) {
            throw new Exception('T8已經有資料，請確認。');
        }

        // 使用交易確保資料一致性
        $this->t8Connection->beginTransaction();

        try {
            // 1. 處理銷售人員與部門
            $depId = $this->handleSalesPersonAndDept($parsedData);
            // // 2. 處理客戶資料
            $this->handleCustomerData($parsedData);
            // 3. 處理專案資料
            $this->handleProjectData($parsedData);

            // 4. 處理電梯材料資料
            // $salIncomeApplyDetailRows = $this->handleElevatorData(
            //     $parsedData,
            //     $facilityNumbers,
            //     $depId
            // );
            // 5) 組 salOrderStagePay（整體合約階段收款）
            $salOrderStagePayRows = $this->buildStagePayRows(
                $parsedData['contractno'],
                $parsedData['total_sale_price'],
                $parsedData['pay_details'],
                $parsedData['signing_date'],
                $parsedData['first_arrival_date'] // 取第一台的到工日期（若有）
            );
            ddd($salOrderStagePayRows);
            // 6) 組 SubOrder（每台電梯的設備/安裝 + 作番項目）
            $subOrderRows = $this->buildSubOrderRows(
                $parsedData['contractno'],
                $parsedData['signing_date'],
                $parsedData['elevators'],
                $facilityNumbers,
                $parsedData['pay_details'],
                $parsedData['customer_type']
            );

            // 5. 準備要插入的主檔和明細資料
            $apiData = $this->prepareDataForInsert($parsedData, $depId, $salIncomeApplyDetailRows);


            $this->t8Connection->commit();

            return [
                'status' => '1',
                'data' => 'Success',
                'api_data' => $apiData // 回傳準備好的 API 資料
            ];
        } catch (Exception $e) {
            $this->t8Connection->rollBack();
            throw $e;
        }
    }

    /**
     * 解析輸入資料
     */
    protected function parseInputData(array $data, string $customerNo, string $userId): array
    {
        $parsedData = [
            'contractno' => $data['contract_no'] ?? '',
            'customer' => $data['customer'] ?? '',
            'phone' => $data['person_phone'] ?? '',
            'vat' => $data['uscc'] ?? '',
            'salesman' => $data['salesman'] ?? '',
            'contract_begin_date' => $data['contract_begin_date'] ?? '',
            'contract_end_date' => $data['contract_end_date'] ?? '',
            'elevators' => json_decode($data['elevators'] ?? '[]', true),
            'user_id' => $userId,
            'invoice' => $data['invoice'] ?? '',
            'invoice_address' => $data['invoice_address'] ?? '',
            'total_sale_price' => intval($data['total_sale_price'] ?? 0),
            'signing_date' => str_replace('-', '', $data['sign_date'] ?? ''),
            'case_name' => $data['case_name'] ?? '',
            'BizPartnerId1' => $data['customerid'] ?? '',
            'wmsIsit' => $data['wmsIsit'] ?? 0,
            'num' => $data['num'] ?? null,
            'ContactAddress' => $data['invoice_address'] ?? '',
            'postCode' => $data['postal_code'] ?? '',
            'pay_details' => json_decode($data['pay_arr'] ?? '[]', true),
        ];

        // 設定 BizPartnerId
        $parsedData['BizPartnerId'] = $parsedData['wmsIsit'] == 1
            ? $parsedData['BizPartnerId1']
            : $customerNo;

        // 時間格式化
        $parsedData['createTime'] = Carbon::now()->subHours(8)->format('YmdHis');
        $parsedData['beginDate'] = str_replace('-', '', $parsedData['contract_begin_date']);
        $parsedData['endDate'] = str_replace('-', '', $parsedData['contract_end_date']);

        return $parsedData;
    }

    /**
     * 驗證必要資料
     */
    protected function validateData(array $data, array $facilityNumbers): void
    {
        if (empty($data['BizPartnerId'])) {
            throw new Exception('客戶代碼為空');
        }

        if (empty($data['contractno'])) {
            throw new Exception('合約號不能為空');
        }

        foreach ($facilityNumbers as $index => $facilityNo) {
            if (empty($facilityNo)) {
                throw new Exception("作番號 " . ($index + 1) . " 為空，請回上頁選填。");
            }
        }
    }

    /**
     * 檢查合約是否已存在
     */
    protected function checkExistingContract(string $contractNo, string $userId): bool
    {
        if ($userId == 'M0225') {
            return false;
        }

        return $this->t8Connection->table('salIncomeApplyMaster')
            ->where('BillNo', $contractNo)
            ->exists();
    }

    /**
     * 處理銷售人員與部門資料
     */
    protected function handleSalesPersonAndDept(array $data): string
    {
        $salesPerson = $this->t8Connection->table('comPerson')
            ->where('PersonId', $data['salesman'])
            ->first();

        if (!$salesPerson || empty($salesPerson->DeptId)) {
            throw new Exception('T8查無此人');
        }

        $depId = $salesPerson->DeptId;

        // 特殊部門轉換 (簽約日期在 2025-02-01 之前)
        if ($data['signing_date'] < '20250201') {
            $deptMapping = [
                'A5033' => '3113',
                'A5053' => '3123',
                'A5063' => '3133',
                'A5073' => '3143',
                'A5022' => '3153',
            ];

            $depId = $deptMapping[$depId] ?? $depId;
        }

        return $depId;
    }

    /**
     * 處理客戶資料
     */
    protected function handleCustomerData(array $data): void
    {

        $existingCustomer = $this->t8Connection->table('comBusinessPartner')
            ->where('BizPartnerId', $data['BizPartnerId'])
            ->first();

        if (!$existingCustomer) {
            $this->createBusinessPartnerAndCustomer($data);
        }
    }

    /**
     * 建立商業夥伴與客戶資料
     */
    protected function createBusinessPartnerAndCustomer(array $data): void
    {
        $bizPartnerCateGory = empty($data['vat']) ? 2 : 1;
        // 建立 comBusinessPartner
        $insertData = [
            'BizPartnerId' => $data['BizPartnerId'],
            'BizPartnerName' => $data['customer'],
            'BusinessAttr' => 1,
            'CountryId' => 'TW',
            'WorkTelNo' => $data['person_phone'] ?? '',  // ← 加上預設值
            'BizToDate' => 99999999,
            'TaxNo' => $data['vat'] ?? '',  // ← 加上預設值
            'EnterpriseName' => $data['customer'],
            'ContactAddress' => $data['ContactAddress'] ?? '',  // ← 加上預設值
            'CreatorId' => $data['user_id'],
            'CreateTime' => $data['createTime'],
            'BizPartnerTypeId' => '10',
            'Postalcode' => $data['postCode'] ?? '',  // ← 加上預設值
            'InternalId' => $this->generateInternalId('comBusinessPartner', $data['BizPartnerId']),
        ];
        $comBusinessPartner = $this->t8Connection->table('comBusinessPartner')->insert($insertData);

        // 建立 comCustomer
        $comCustomer = $this->t8Connection->table('comCustomer')->insert([
            'OrgId' => '1000',
            'BizPartnerTypeId' => '10',
            'conditionId' => '0008',
            'CurrId' => 'TWD',
            'BizPartnerId' => $data['BizPartnerId'],
            'PersonId' => $data['salesman'],
            'CreatorId' => $data['user_id'],
            'IsInUsed' => 1,
            'InvoiceAddress' => $data['invoice_address'],
            'CreateTime' => $data['createTime'],
            'CreditorOrgId' => '1000',
            'BizPartnerCateGory' => $bizPartnerCateGory,
            'NeedPaperInvoice' => 1,
            'PaperFormat' => 1,
            'InvoiceId' => 35,
            'InternalId' => $this->generateInternalId('comCustomer', $data['BizPartnerId']),
        ]);
    }

    /**
     * 處理專案資料
     */
    protected function handleProjectData(array $data): void
    {
        $existingProject = $this->t8Connection->table('comProject')
            ->where('ProjectId', $data['contractno'])
            ->exists();

        if (!$existingProject) {
            $this->t8Connection->table('comProject')->insert([
                'ProjectId' => $data['contractno'],
                'ProjectName' => $data['case_name'],
                'TypeId' => 'C0',
                'CreateTime' => $data['createTime'],
                'CreatorId' => $data['user_id'],
                'IsInUsed' => 1,
                'InternalId' => $this->generateInternalId('comProject', $data['contractno']),
            ]);
        }
    }
    protected function buildStagePayRows(string $contractNo, int $totalPrice, array $payDetails, int $signingDate, ?int $arrivalDate): array
    {
        $rows = [];
        $sum = 0;
        $bogaMap = ['寶佳出貨前30天', '寶佳出貨後10天', '貨抵工地後90天', '安裝試車後90天', '交車後270天'];

        $nameMap = [
            '1' => '訂金',
            '2' => '簽約後',
            '3' => '貨抵工地',
            '4' => '其他',
            '5' => '安裝完畢後',
            '6' => '試車後',
            '7' => '交車後',
        ];

        $monthSeq = 0;

        foreach ($payDetails as $i => $pay) {
            $payKind   = (string)($pay['pay_kind'] ?? '');
            $scale     = (float)($pay['pay_scale'] ?? 0);
            $amt       = (int)   round($pay['pay_amount'] ?? 0);
            $condName  = (string)($pay['condition_name'] ?? '');
            $condDays  = (int)   ($pay['condition_date'] ?? 0);

            // 最後一期金額兜回 total
            if ($i === count($payDetails) - 1) {
                $amt = max(0, $totalPrice - $sum);
            } else {
                $sum += $amt;
            }

            // PayStage 名稱
            $payStage = $condDays > 0 ? ($condName . $condDays . '天') : ($nameMap[$payKind] ?? '其他');

            // 計畫收款日
            $planDate = $signingDate;
            if ($payKind === '3' && $arrivalDate) {
                $planDate = $arrivalDate;
            } elseif (ctype_digit($payKind) && (int)$payKind > 3 && $arrivalDate) {
                $monthSeq++;
                $pay = Carbon::createFromFormat('Ymd', (string)$arrivalDate)->addMonths($monthSeq);
                $planDate = (int)$pay->format('Ymd');
            }

            $rows[] = [
                'PayStage'         => $payStage,
                'PlanPercentage'   => $scale / 100,
                'PlanPayAmt'       => $amt,
                'PlanPayDate'      => (int)$planDate,
                'BillNo'           => $contractNo,
                'RowCode'          => $i + 1,
                'RowNo'            => $i + 1,
                'UnWriteOffOAmount' => $amt,
            ];
        }

        return $rows;
    }
    /// 銷售訂單
    protected function buildSubOrderRows(
        string $contractNo,
        int $signingDate,
        array $elevators,
        array $facilityNumbers,
        array $payDetails,
        int $customerType
    ): array {
        $rows = [];
        $rowCode = 1;

        // 寶佳戰略客戶階段名稱（customer_type != 1 時）
        $bogaStages = ['寶佳出貨前30天', '寶佳出貨後10天', '貨抵工地後90天', '安裝試車後90天', '交車後270天'];

        foreach ($elevators as $idx => $elevator) {
            $facilityNo = $facilityNumbers[$idx] ?? null;
            if (!$facilityNo) {
                throw new Exception('作番號缺漏：第 ' . ($idx + 1) . ' 筆');
            }

            $itemPrice = (int) round($elevator['item_price_ct'] ?? $elevator['elevator_price'] ?? 0);
            $countPrice = 0;
            $bogaIdx = 0;

            foreach ($payDetails as $i => $pay) {
                $payKind = (int)($pay['pay_kind'] ?? 0);
                $scale   = (float)($pay['pay_scale'] ?? 0);

                // 期數對應名稱
                $stageName = '';
                if ($customerType == 1) {
                    $condDays = (int)($pay['condition_date'] ?? 0);
                    $condName = (string)($pay['condition_name'] ?? '');
                    $stageName = $condDays > 0 ? ($condName . $condDays . '天') : $this->nameByPayKind($payKind);
                } else {
                    $stageName = $bogaStages[$bogaIdx] ?? '其他';
                    $bogaIdx++;
                }

                // 本期金額
                $amt = (int) round($itemPrice * ($scale / 100));
                if ($i === count($payDetails) - 1) {
                    // 最後一期兜回總價
                    $amt = max(0, $itemPrice - $countPrice);
                }
                $countPrice += $amt;

                // 設備/安裝
                $materialId = ($payKind <= 3) ? 'A40001' : 'A40008';

                $rows[] = [
                    'TaxId'          => 'ST005',
                    'RequirementDate' => (int)$signingDate,
                    'ConsignmentDate' => (int)$signingDate,
                    'BillNo'         => $contractNo,
                    'RowCode'        => $rowCode++,
                    'ItemType'       => 1,
                    'MaterialId'     => $materialId,
                    'SUnitId'        => 'SET',
                    'SQuantity'      => 1,
                    'SPrice'         => $amt,
                    'CU_MaterialId'  => $facilityNo,
                    'ProjectId'      => $contractNo,
                    'PresentSQty'    => 0,
                    'CU_FundId'      => $stageName,
                ];
            }

            // 作番項目（產品）
            $rows[] = [
                'TaxId'           => 'ST005',
                'RequirementDate' => (int)$signingDate,
                'ConsignmentDate' => (int)$signingDate,
                'BillNo'          => $contractNo,
                'RowCode'         => $rowCode++,
                'ItemType'        => 0,
                'MaterialId'      => $facilityNo,
                'SUnitId'         => 'SET',
                'SQuantity'       => 1,
                'SPrice'          => 0,
                'CU_MaterialId'   => $facilityNo,
                'ProjectId'       => $contractNo,
                'PresentSQty'     => 0,
            ];
        }

        return $rows;
    }

    protected function nameByPayKind(int $kind): string
    {
        return [
            1 => '訂金',
            2 => '簽約後',
            3 => '貨抵工地',
            4 => '其他',
            5 => '安裝完畢後',
            6 => '試車後',
            7 => '交車後',
        ][$kind] ?? '其他';
    }
    /**
     * 確保材料存在
     */
    protected function ensureMaterialExists(string $facilityNo, array $data): void
    {
        $exists = $this->t8Connection->table('comMaterial')
            ->where('MaterialId', $facilityNo)
            ->exists();
        if (!$exists) {
            $this->createAllMaterialTables($facilityNo, $data);
        }
    }

    /**
     * 建立所有材料相關資料表
     */
    protected function createAllMaterialTables(string $facilityNo, array $data): void
    {
        $createTime = $data['createTime'];
        $userId = $data['user_id'];
        $caseName = $data['case_name'];

        // 1. comMaterial
        $this->t8Connection->table('comMaterial')->insert([
            'FOrgid' => '1000',
            'MaterialId' => $facilityNo,
            'MaterialTypeId' => '10',
            'MaterialCategoryId' => 'A',
            'CreatorId' => $userId,
            'CreateTime' => $createTime,
            'LastOperatorId' => $userId,
            'LastOperateTime' => $createTime,
            'InternalId' => $this->generateInternalId('comMaterial', $facilityNo),
        ]);

        // 2. comMaterialGroup
        $this->t8Connection->table('comMaterialGroup')->insert([
            'MaterialTypeId' => '10',
            'MaterialId' => $facilityNo,
            'MaterialName' => $caseName,
            'MaterialCategoryId' => 'A',
            'IsInUsed' => 1,
            'UnitId' => 'SET',
            'CreatorId' => $userId,
            'CreateTime' => $createTime,
            'LastOperatorId' => $userId,
            'LastOperateTime' => $createTime,
            'InternalId' => $this->generateInternalId('comMaterialGroup', $facilityNo),
        ]);

        // 3. comMaterialPurchases
        $this->t8Connection->table('comMaterialPurchases')->insert([
            'Orgid' => '1000',
            'MaterialTypeId' => '10',
            'MaterialId' => $facilityNo,
            'CurrId' => 'TWD',
            'SUnitId' => 'SET',
            'TaxId' => 'ST005',
            'CreatorId' => $userId,
            'CreateTime' => $createTime,
            'LastOperatorId' => $userId,
            'LastOperateTime' => $createTime,
            'InternalId' => $this->generateInternalId('comMaterialPurchases', $facilityNo),
        ]);

        // 4. plsMaterialPlanData
        $this->t8Connection->table('plsMaterialPlanData')->insert([
            'PlanRangeId' => 1000,
            'MaterialId' => $facilityNo,
            'FOrgId' => 1000,
            'MaterialTypeId' => 10,
            'CreatorId' => $userId,
            'CreateTime' => $createTime,
            'DefaultDemandOrg' => 1000,
            'LastOperatorId' => $userId,
            'LastOperateTime' => $createTime,
            'InternalId' => $this->generateInternalId('plsMaterialPlanData', $facilityNo),
        ]);

        // 5. comMaterialSales
        $this->t8Connection->table('comMaterialSales')->insert([
            'OrgId' => 1000,
            'MaterialTypeId' => 10,
            'MaterialId' => $facilityNo,
            'CurrId' => 'TWD',
            'SUnitId' => 'SET',
            'SupplyOrgId' => 1000,
            'CreatorId' => $userId,
            'CreateTime' => $createTime,
            'IsInUsed' => 1,
            'LastOperatorId' => $userId,
            'LastOperateTime' => $createTime,
            'InternalId' => $this->generateInternalId('comMaterialSales', $facilityNo),
        ]);

        // 6. coMaterialCost
        $this->t8Connection->table('coMaterialCost')->insert([
            'FOrgId' => 1000,
            'MaterialTypeId' => 10,
            'MaterialId' => $facilityNo,
            'CostItemId' => 'C010',
            'CreatorId' => $userId,
            'CreateTime' => $createTime,
            'LastOperatorId' => $userId,
            'LastOperateTime' => $createTime,
            'InternalId' => $this->generateInternalId('coMaterialCost', $facilityNo),
        ]);

        // 7. comMaterialInventory
        $this->t8Connection->table('comMaterialInventory')->insert([
            'FOrgId' => 1000,
            'MaterialTypeId' => 10,
            'MaterialId' => $facilityNo,
            'CreatorId' => $userId,
            'CreateTime' => $createTime,
            'LastOperatorId' => $userId,
            'LastOperateTime' => $createTime,
            'InternalId' => $this->generateInternalId('comMaterialInventory', $facilityNo),
        ]);

        // 8. comMaterialQuality
        $this->t8Connection->table('comMaterialQuality')->insert([
            'OrgId' => 1000,
            'MaterialTypeId' => 10,
            'MaterialId' => $facilityNo,
            'QMUnitId' => 'SET',
            'CreatorId' => $userId,
            'CreateTime' => $createTime,
            'LastOperatorId' => $userId,
            'InternalId' => $this->generateInternalId('comMaterialQuality', $facilityNo),
        ]);
    }

    /**
     * 計算分期付款明細
     */
    protected function calculateInstallments(array $elevator, array $data, string $facilityNo, int &$row): array
    {
        $rows = [];
        $oneElevatorPrice = round($elevator['contract_price']);
        $payType = $data['payType'];
        // 分期月數
        $installmentMonths = ComFeeType::where('FeeTypeId', $payType)
            ->value('StageCount');

        // 總分期數
        $totalInstallments = $elevator['maintain_months'] / $installmentMonths;
        // 取得起始付款日（下一個25號）
        $startDate = $this->getNext25thDate($data['pay_begin_date']);

        for ($i = 0; $i < $totalInstallments; $i++) {
            $row++;

            // 計算付款日期
            $payMonth = $i * $installmentMonths;
            $payDate = Carbon::parse($startDate)->addMonths($payMonth);
            $payDay = $payDate->format('Ymd');

            // 計算每期金額
            $periodPrice = $oneElevatorPrice * $installmentMonths;

            // 最後一期調整（避免累加誤差）
            if ($i == $totalInstallments - 1) {
                $periodPrice = $oneElevatorPrice *
                    ($elevator['maintain_months'] - $i * $installmentMonths);
            }

            $rows[] = [
                'BillNo' => $data['contractno'],
                'IncomeId' => $payType,
                'TaxId' => 'ST005',
                'RowCode' => $row,
                'RowNo' => $row,
                'ItemType' => 1,
                'OAmountWithTax' => intval($periodPrice),
                'SQuantity' => $installmentMonths,
                'ProjectId' => $data['contractno'],
                'FromBillNo' => $data['contractno'],
                'CU_MaterialId' => $facilityNo,
                'CU_EstPayDate' => intval($payDay)
            ];
        }

        return $rows;
    }

    /**
     * 準備要插入的資料（給 API 使用）
     */
    protected function prepareDataForInsert(array $data, string $depId, array $detailRows): array
    {
        $mainSalesOrder = [
            'name' => 'MainSalesOrder',
            'rows' => [[
                'BillNo'         => $data['contractno'],
                'BillDate'       => (int) $data['signing_date'],
                'TypeId'         => 'SO',
                'FOrgId'         => '1000',
                'OrgId'          => '1000',
                'ModeId'         => 'M',                  // M 新梯 / T 汰改
                'BizPartnerId'   => $data['BizPartnerId'],
                'CurrId'         => 'TWD',
                'CurrOAmount'    => 1,
                'CurrLAmount'    => 1,
                'PersonId'       => $data['salesman'],
                'DeptId'         => $depId,
                'DueToId'        => $data['BizPartnerId'],
                'TradeConditionId' => '',
                'TaxId'          => 'ST005',
                'CreditorCompId' => '1001',
                'CreditorOrgId'  => '1000',
                'CreatorId'      => $data['user_id'],
                'CU_PersonId'    => $data['salesman'],
                'CU_DeptId'      => $depId,
                'X_isWEBAPI'     => 1,
            ]]
        ];

        $detailData = [
            'name' => 'salIncomeApplyDetail',
            'rows' => $detailRows
        ];

        return [$mainSalesOrder, $detailData];
    }
    protected function handleFreeM1ElevatorData(array $data, array $facilityNumbers): array
    {
        $subOrderRows = [];
        $rowCode = 1;

        foreach ($data['elevators'] as $index => $elevator) {
            $facilityNo = $facilityNumbers[$index];

            // 確保材料存在
            $this->ensureMaterialExists($facilityNo, $data);

            $humanFee = $elevator['human_fee'] ?? 0;

            if ($humanFee > 0) {
                // ✅ 有人工費: 新增人工費項目
                $subOrderRows[] = [
                    'TaxId' => 'ST005',
                    'RequirementDate' => (int) $data['signing_date'],
                    'ConsignmentDate' => (int) $data['signing_date'],
                    'BillNo' => $data['contractno'],
                    'RowCode' => $rowCode,
                    'ItemType' => 1,
                    'MaterialId' => 'A40002', // 人工費材料代碼
                    'SUnitId' => 'SET',
                    'SQuantity' => 1,
                    'SPrice' => (int) $humanFee,
                    'CU_MaterialId' => $facilityNo,
                    'ProjectId' => $data['contractno'],
                    'CU_FundId' => '人工費',
                ];
                $rowCode++;

                // ✅ 作番號項目 (數量為0)
                $subOrderRows[] = [
                    'TaxId' => 'ST005',
                    'RequirementDate' => (int) $data['signing_date'],
                    'ConsignmentDate' => (int) $data['signing_date'],
                    'BillNo' => $data['contractno'],
                    'RowCode' => $rowCode,
                    'ItemType' => 0,
                    'MaterialId' => $facilityNo,
                    'SUnitId' => 'SET',
                    'SQuantity' => 1,
                    'SPrice' => 0,
                    'CU_MaterialId' => $facilityNo,
                    'ProjectId' => $data['contractno'],
                    'PresentSQty' => 0,
                    'PresentQty' => 0,
                ];
                $rowCode++;
            } else {
                // ✅ 無人工費: 作番號項目 (贈品數量為1)
                $subOrderRows[] = [
                    'TaxId' => 'ST005',
                    'RequirementDate' => (int) $data['signing_date'],
                    'ConsignmentDate' => (int) $data['signing_date'],
                    'BillNo' => $data['contractno'],
                    'RowCode' => $rowCode,
                    'ItemType' => 0,
                    'MaterialId' => $facilityNo,
                    'SUnitId' => 'SET',
                    'SQuantity' => 0,
                    'SPrice' => 0,
                    'CU_MaterialId' => $facilityNo,
                    'ProjectId' => $data['contractno'],
                    'PresentSQty' => 1, // 贈品數量
                    'PresentQty' => 0,
                ];
                $rowCode++;
            }
        }

        return $subOrderRows;
    }

    /**
     * 計算總人工費
     */
    protected function calculateTotalHumanFee(array $elevators): int
    {
        $total = 0;
        foreach ($elevators as $elevator) {
            $total += (int) ($elevator['human_fee'] ?? 0);
        }
        return $total;
    }
    /**
     * 取得下一個 25 號
     */
    protected function getNext25thDate(string $date): string
    {
        $carbon = Carbon::parse($date);

        if ($carbon->day >= 25) {
            $carbon->addMonth();
        }

        $carbon->day(25);

        return $carbon->format('Y-m-d');
    }
    /**
     * 建立長約送M1的收款階段
     */
    protected function createFreeM1StagePay(array $data, int $totalHumanFee): array
    {
        // 計算下一個25號
        $payDay = str_replace('-', '', $this->getNext25thDate($data['contract_begin_date']));

        if ($totalHumanFee == 0) {
            // ✅ 無人工費: 免費階段
            return [[
                'PayStage' => '免費',
                'PlanPercentage' => 1.0,
                'PlanPayAmt' => 0,
                'PlanPayDate' => (int) $payDay,
                'BillNo' => $data['contractno'],
                'RowCode' => 1,
                'RowNo' => 1,
                'UnWriteOffOAmount' => 0,
            ]];
        } else {
            // ✅ 有人工費: 訂金階段
            return [[
                'PayStage' => '訂金',
                'PlanPercentage' => 1.0,
                'PlanPayAmt' => $totalHumanFee,
                'PlanPayDate' => (int) $payDay,
                'BillNo' => $data['contractno'],
                'RowCode' => 1,
                'RowNo' => 1,
                'UnWriteOffOAmount' => 0,
            ]];
        }
    }
    /**
     * 準備長約送M1的API資料
     */
    protected function prepareFreeM1DataForInsert(
        array $data,
        string $depId,
        array $subOrderRows,
        array $salOrderStagePayRows
    ): array {
        // 主檔資料
        $mainSalesOrder = [
            'name' => 'MainSalesOrder',
            'rows' => [[
                'BillNo' => $data['contractno'],
                'BillDate' => (int) $data['signing_date'],
                'TypeId' => 'SO',
                'FOrgId' => '1000',
                'OrgId' => '1000',
                'ModeId' => 'T', // T汰改 M新梯
                'BizPartnerId' => $data['BizPartnerId'],
                'CurrId' => 'TWD',
                'CurrOAmount' => 1,
                'CurrLAmount' => 1,
                'DeptId' => $depId,
                'PersonId' => $data['salesman'],
                'DueToId' => $data['BizPartnerId'],
                'TradeConditionId' => '',
                'TaxId' => 'ST005',
                'CreditorCompId' => '1001',
                'CreditorOrgId' => '1000',
                'CreatorId' => $data['user_id'],
                'X_isWEBAPI' => 1,
                'CU_PersonId' => $data['salesman'],
                'CU_DeptId' => $depId,
            ]]
        ];

        // 明細資料
        $subOrder = [
            'name' => 'SubOrder',
            'rows' => $subOrderRows
        ];

        // 收款階段
        $salOrderStagePay = [
            'name' => 'salOrderStagePay',
            'rows' => $salOrderStagePayRows
        ];

        return [$mainSalesOrder, $subOrder, $salOrderStagePay];
    }
    /**
     * 產生 Internal ID
     * TODO: 實作實際的 Internal ID 產生邏輯
     */
    protected function generateInternalId(string $table, string $id): int
    {
        // 這裡應該實作您原本的 get_InterialId 邏輯
        // 暫時使用時間戳記
        return time() + rand(1000, 9999);
    }
}
