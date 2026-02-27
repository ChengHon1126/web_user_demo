<x-approval-form :allData="$allData">
    <div class="grid grid-cols-12 md:grid-cols-12 gap-2">
        <input type="hidden" name="contract_no" :value="mainData.contract_no" :disabled="!isCreate" />
        <input type="hidden" name="area_no" :value="mainData.area_no" :disabled="!isCreate" />
        <input type="hidden" name="dept_id" :value="mainData.creator_dept" :disabled="!isCreate" />
        <!--申請日期-->
        <x-approval.input c="6" m="4" field="created_date" label="申請日期" disabled />
        <!--申請部門-->
        <x-approval.input c="6" m="4" field="creator_dept_name" label="申請部門" disabled />
        <!--申請人-->
        <x-approval.input c="6" m="4" field="creator_name" label="申請人" disabled />
        <!--附件-->
        <x-approval.files c="12" m="12" field="attachments" label="附件 (限圖檔及PDF,會自動展開畫面)" :condition="$isStart" :file="$allData['mainData']['attachments'] ?? []" />
    </div>
</x-approval-form>