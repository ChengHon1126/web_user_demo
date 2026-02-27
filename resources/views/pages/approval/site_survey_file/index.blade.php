<x-approval-form :allData="$allData" width="850px">
    <!--無權限-->
    @if($isCreate && !$allData['isWarehouse'])
        <x-approval.nopermission text="您不是此作番工勘人員，無權限申請。" />
    @endif
    @if($isCreate && $allData['isProduct'])
        <x-approval.nopermission text="{{$allData['isProduct']}}已排產，無法申請。" />
    @endif
    <!--表頭-->
    <div class="grid grid-cols-12 md:grid-cols-12 gap-2">
        <input type="hidden" name="wip_id" :value="mainData.wip_id" :disabled="!isCreate" />
        <input type="hidden" name="isNewMA" :value="mainData.isNewMA" :disabled="!isCreate" />        
        <input type="hidden" name="contract_type" :value="mainData.contract_type" :disabled="!isCreate" />       
        <input type="hidden" name="sales_id" :value="mainData.sales_id" :disabled="!isCreate" x-ref="sales_id" />
        <input type="hidden" name="warehouse_id" :value="mainData.warehouse_id" :disabled="!isCreate" />
        <input type="hidden" name="draftsman_id" :value="mainData.draftsman_id" :disabled="!isCreate" x-ref="draftsman_id" />
        <input type="hidden" name="designer_id" :value="mainData.designer_id" :disabled="!isCreate" x-ref="designer_id" />
        <input type="hidden" name="marketing_id" :value="mainData.marketing_id" :disabled="!isCreate" x-ref="marketing_id" />
        <!--申請日期-->
        <x-approval.input c="6" m="2" field="created_date" label="申請日期" disabled />
        <!--合約種類-->
        <x-approval.input c="6" m="2" field="contract_type_name" label="合約種類" disabled />
        <!--合約號-->
        <x-approval.input c="6" m="2" field="contract_no" label="合約號" readonly disabled="!isCreate" />
        <!--客戶-->
        <x-approval.input c="6" m="4" field="custom" label="客戶" readonly disabled="!isCreate" />
        <!--軌道長度-->
        <x-approval.select c="6" m="2" field="track_length" label="軌道長度" disabled="!isStart" class="text-center justify-center !px-0">
            <option value="">請選擇</option>
            <option value="2.5M">2.5M</option>
            <option value="3.5M">3.5M</option>
            <option value="5M">5M</option>
        </x-approval.select>
        <!--作番號-->
        <x-approval.input c="6" m="2" field="facility_no" label="作番號" readonly disabled="!isCreate" />
        <!--工勘人員-->
        <x-approval.input c="6" m="2" field="warehouse_name" label="工勘人員" readonly disabled="!isCreate" />
        <!--繪圖人員-->
        <x-approval.input c="6" m="2" field="draftsman_name" label="繪圖人員" readonly disabled="!isCreate" ref="draftsman_id" />
        <!--營業人員-->
        <x-approval.input c="6" m="2" field="sales_name" label="營業/契約人員" readonly disabled="!isCreate" ref="sales_id" />
        <!--設計人員-->
        <x-approval.input c="6" m="2" field="designer_name" label="設計人員" readonly disabled="!isCreate" ref="designer_id" />
        <!--業務人員-->
        <x-approval.input c="6" m="2" field="marketing_name" label="業務人員" readonly disabled="!isCreate" ref="marketing_id" />
    </div>
    <!--附件-->
    <x-approval.files field="attachments" text="附件" :condition="$isStart" :file="$allData['mainData']['attachments'] ?? []" />
    @if($allData['mainData']['isNewMA'] == '1' && $currentStep!='START')
    <!--營技改圖附件-->
    <x-approval.files field="attachments2" text="營技改圖附件" maxFileSize="20MB" :condition="$currentStep=='N1'&&$allData['N1_permit']" :file="$allData['mainData']['attachments2'] ?? []" />
    @endif    
</x-approval-form>