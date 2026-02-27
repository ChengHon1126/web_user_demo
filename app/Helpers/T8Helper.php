<?php

use Illuminate\Support\Facades\DB;

if (!function_exists('getCustomerNamesByProjects')) {
    /**
     * 批量查詢合約對應的客戶名稱
     * 查詢順序: salSalesOrder → salIncomeApplyMaster → comBusinessPartner
     *
     * @param array $projectIds 合約號陣列
     * @return array 合約號 => 客戶名稱的對照表
     */
    function getCustomerNamesByProjects(array $projectIds): array
    {
        if (empty($projectIds)) {
            return [];
        }

        $dbT8 = DB::connection('t8_online');

        // 第一次查詢: salSalesOrder
        $customerMap = $dbT8->table('salSalesOrder as Detail')
            ->select('Detail.BillNo', 'customer.BizPartnerName')
            ->join('salSalesOrder as Main', 'Main.BillNo', '=', 'Detail.BillNo')
            ->join('comBusinessPartner as customer', 'Main.BizPartnerId', '=', 'customer.BizPartnerId')
            ->whereIn('Detail.BillNo', $projectIds)
            ->distinct()
            ->pluck('BizPartnerName', 'BillNo')
            ->toArray();

        // 找出未查到的合約號
        $missingProjectIds = array_diff($projectIds, array_keys($customerMap));

        // 第二次查詢: salIncomeApplyMaster
        if (!empty($missingProjectIds)) {
            $additionalCustomers = $dbT8->table('salIncomeApplyMaster')
                ->select('salIncomeApplyMaster.BillNo', 'customer.BizPartnerName')
                ->join('comBusinessPartner as customer', 'salIncomeApplyMaster.BizPartnerId', '=', 'customer.BizPartnerId')
                ->whereIn('salIncomeApplyMaster.BillNo', $missingProjectIds)
                ->distinct()
                ->pluck('BizPartnerName', 'BillNo')
                ->toArray();

            $customerMap = array_merge($customerMap, $additionalCustomers);

            // 再次找出仍未查到的合約號
            $missingProjectIds = array_diff($missingProjectIds, array_keys($additionalCustomers));
        }

        // 第三次查詢: 直接用合約號當 BizPartnerId 查詢 comBusinessPartner
        if (!empty($missingProjectIds)) {
            $directCustomers = $dbT8->table('comBusinessPartner')
                ->select('BizPartnerId', 'BizPartnerName')
                ->whereIn('BizPartnerId', $missingProjectIds)
                ->pluck('BizPartnerName', 'BizPartnerId')
                ->toArray();

            $customerMap = array_merge($customerMap, $directCustomers);
        }

        return $customerMap;
    }
}
