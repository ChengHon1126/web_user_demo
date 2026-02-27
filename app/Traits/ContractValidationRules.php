<?php

namespace App\Traits;

trait ContractValidationRules
{
    /**
     * 取得合約驗證規則
     */
    protected function getContractValidationRules(): array
    {
        return [
            // 客戶資料
            'customer_id' => 'nullable|string',
            'customer_type' => 'required|in:1,2,3',
            'customer' => 'required|string|max:255',
            'uscc' => 'nullable|string|max:20',
            'case_name' => 'required|string|max:255',
            'person_name' => 'required|string|max:100',
            'person_phone' => 'nullable|string|max:20',
            'contact_name' => 'nullable|string|max:100',
            'contact_phone' => 'nullable|string|max:20',
            'contact_email' => 'nullable|email|max:255',
            'contact_title' => 'nullable|string|max:50',

            // 發票地址
            'postal_code' => 'required|string|size:6',
            'city' => 'required|string',
            'district' => 'required|string',
            'road_name' => 'nullable|string|max:255',
            'invoice_address' => 'required|string|max:500',

            // 聯絡地址
            'contact_city' => 'nullable|string',
            'contact_district' => 'nullable|string',
            'contact_road_name' => 'nullable|string|max:255',
            'contact_address' => 'nullable|string|max:500',

            // 作番地址
            'facility_city' => 'required|string',
            'facility_district' => 'required|string',
            'facility_road_name' => 'required|string|max:255',
            'facility_address' => 'required|string|max:500|min:8',
            'facility_area_no' => 'required|string',

            // 合約資料
            'contract_no' => 'required|string|max:50',
            'contract_type' => 'required|in:new,free_to_charge,renew_priceissue,longcontract_m1_free_charge,longcontract_m1_free_charge_renew',
            'total_price' => 'required|numeric|min:0',
            'payment_kind' => 'required|string',
            'sign_date' => 'required|date',
            'contract_begin_date' => 'required|date',
            'contract_end_date' => 'required|date|after:contract_begin_date',
            'maint_begin_date' => 'required|date',
            'maint_end_date' => 'required|date|after:maint_begin_date',
            'maintain_method' => 'required|in:A,B,C,D,E,F,G,ABC',
            'maint_manager' => 'nullable|string',
            'discount' => 'nullable|numeric|min:0|max:100',
            'pay_begin_date' => 'required|date',

            // 組織資料
            'city_no' => 'nullable|string',
            'manager_id' => 'nullable|string',
            'director_id' => 'nullable|string',
            'salesman' => 'nullable|string|max:100',
            'salesman_name' => 'nullable|string|max:100',

            // 其他
            'penalty_rules' => 'nullable|json',

            // 電梯資料
            'elevators' => 'required|json',

            // 檔案
            'files.*' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
        ];
    }

    /**
     * 取得合約驗證錯誤訊息
     */
    protected function getContractValidationMessages(): array
    {
        return [
            'customer_type.required' => '請選擇客戶類別',
            'customer.required' => '請填寫發票抬頭',
            'case_name.required' => '請填寫案件名稱',
            'postal_code.required' => '請填寫郵遞區號',
            'postal_code.size' => '郵遞區號必須為 6 碼',
            'person_name.required' => '請填寫聯絡人姓名',

            'city.required' => '請選擇縣市',
            'district.required' => '請選擇區域',
            'invoice_address.required' => '請填寫發票地址',

            'facility_city.required' => '請選擇作番縣市',
            'facility_district.required' => '請選擇作番區域',
            'facility_road_name.required' => '請填寫作番路名',
            'facility_address.required' => '請填寫作番地址',
            'facility_address.min' => '作番地址至少需要 8 個字元',
            'facility_area_no.required' => '請選擇作番區域',

            'contract_no.required' => '請填寫合約編號',
            'contract_type.required' => '請選擇合約類型',
            'total_price.required' => '請填寫合約金額',
            'total_price.numeric' => '合約金額必須為數字',
            'payment_kind.required' => '請選擇分期方式',
            'sign_date.required' => '請填寫簽約日',
            'contract_begin_date.required' => '請填寫合約開始日期',
            'contract_end_date.required' => '請填寫合約結束日期',
            'contract_end_date.after' => '合約結束日期必須在開始日期之後',
            'maint_begin_date.required' => '請填寫保養開始日期',
            'maint_end_date.required' => '請填寫保養結束日期',
            'maint_end_date.after' => '保養結束日期必須在開始日期之後',
            'maintain_method.required' => '請選擇保養別',
            'pay_begin_date.required' => '請填寫收款開始日',

            'elevators.required' => '請至少新增一台電梯',
            'elevators.json' => '電梯資料格式錯誤',

            'files.*.mimes' => '檔案格式只接受 PDF, Word, JPG, PNG',
            'files.*.max' => '檔案大小不得超過 10MB',
        ];
    }
    /**
     * 額外的合約驗證邏輯
     */
    protected function validateContractData($request): void
    {
        // 解析電梯資料
        $elevators = json_decode($request->elevators, true);

        if (empty($elevators)) {
            throw new \Exception('請至少新增一台電梯');
        }

        // 驗證續簽約必須上傳附件
        if ($request->contract_type != 'renew_priceissue' && !$request->hasFile('files')) {
            throw new \Exception('請上傳合約');
        }

        if ($request->inWip) {
            //長約
            if ($request->warehouseid == null) {
                throw new \Exception('請選擇工堪人員');
            }
            // ddd($elevators);
            foreach ($elevators as $key => $elevator) {
                if (empty($elevator['contract_arrival_date'])) {
                    // ddd(123);
                    throw new \Exception('電梯 ' . $key + 1 . ' 請填寫預計出貨日');
                }
            }
        }
    }
}
