<x-approval-form :allData="$allData">
    <div class="grid grid-cols-12 md:grid-cols-12 gap-2">
        <input type="hidden" name="wip_id" :value="mainData.wip_id" :disabled="!isCreate" />
        <input type="hidden" name="area_no" :value="mainData.area_no" :disabled="!isCreate" />
        <!--申請人-->
        <x-approval.input c="6" m="2" field="creator_name" label="申請人" disabled />
        <!--申請日期-->
        <x-approval.input c="6" m="2" field="created_date" label="申請日期" disabled />
        <!--合約號-->
        <x-approval.input c="6" m="2" field="contract_no" label="合約號" readonly disabled="!isCreate" />
        <!--客戶-->
        <x-approval.input c="6" m="6" field="custom" label="客戶" readonly disabled="!isCreate" />
        <!--案件分區-->
        <x-approval.input c="6" m="2" field="area_name" label="案件分區" disabled />
        <!--作番號-->
        <x-approval.input c="6" m="2" field="facility_no" label="作番號" readonly disabled="!isCreate" />
        <!--贈送月份-->
        <x-approval.select c="6" m="2" field="free_months" label="贈送月份" disabled="!isStart">
            <option value="">請選擇</option>
            <option value="1">1個月</option>
            <option value="2">2個月</option>
            <option value="3">3個月</option>
        </x-approval.select>
        <!--原因-->
        <x-approval.input c="12" m="6" field="reason" label="原因" disabled="!isStart" placeholder="必填" />
    </div>
</x-approval-form>