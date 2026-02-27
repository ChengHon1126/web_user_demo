<x-approval-form :allData="$allData">
    <div class="grid grid-cols-12 md:grid-cols-12 gap-2">
        <input type="hidden" name="contract_no" :value="mainData.contract_no" :disabled="!isCreate" />
        <!--填寫人-->
        <x-approval.input c="3" m="2" field="creator_name" label="填寫人" disabled />
    </div>
</x-approval-form>
