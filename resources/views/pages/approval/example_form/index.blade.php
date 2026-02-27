<x-approval-form :allData="$allData">
    <div class="grid grid-cols-12 md:grid-cols-4 gap-2">
        <input type="hidden" name="contract_no" :value="mainData.contract_no" :disabled="!isCreate" />
        <input type="hidden" name="area_no" :value="mainData.area_no" :disabled="!isCreate" />
        <input type="hidden" name="dept_id" :value="mainData.creator_dept" :disabled="!isCreate" />
        <!--合約號-->
        <x-approval.input c="6" m="1" field="contract_no" label="合約號" readonly disabled="!isStart"/>
        <!--申請日期-->
        <x-approval.input c="6" m="1" field="created_date" label="申請日期" disabled />
        <!--申請部門-->
        <x-approval.input c="6" m="1" field="creator_dept_name" label="申請部門" disabled />
        <!--申請人-->
        <x-approval.input c="6" m="1" field="creator_name" label="申請人" disabled />
        <!--附件-->
        <x-approval.files c="12" m="4" field="attachments" label="附件" acceptedFileTypes="image/*,application/pdf" :condition="$isStart" :file="$allData['mainData']['attachments'] ?? []" />
    </div>    
    <!--明細-->
    <x-approval.title text="明細">
        @if($isStart)
        <button type="button" class="btn btn-sm btn-primary gap-0" @click="copyRows()" x-show="selectedRows.length > 0" >
            複製 (<span x-text="selectedRows.length"></span>)
        </button>
        <button type="button" class="btn btn-sm btn-error gap-0" style="display:none" @click="deleteSelectedRows()" x-show="selectedRows.length > 0">
            刪除選取列 (<span x-text="selectedRows.length"></span>)
        </button>
        <label class="checkbox-wrapper">
            <input type="checkbox" x-model="selectAll" @change="toggleSelectAll()"/>
            <span class="text-sm">全選</span>
        </label>
        @endif
    </x-approval.title>
    <x-approval.detail>
        <template x-for="(item, idx) in detailItems" :key="idx">
            <div class="d-item grid grid-cols-3 md:grid-cols-20 gap-x-2 relative" :data-idx="idx">
                <!--項次-->
                <x-approval.no :c="3" :m="1" />
                <!--作番號-->
                <div class="col-span-1 md:col-span-3">
                    <label class="label">作番號</label>
                    <input type="text" class="input w-full cursor-default text-center px-0 input-gray3" :value="detailItems[idx].facility_no" :name="`detail[${idx}][facility_no]`" readonly :disabled="!isStart" />
                    <input type="hidden" :value="detailItems[idx].wip_id" :name="`detail[${idx}][wip_id]`" :disabled="!isStart" />
                </div>
            </div>
        </template>
    </x-approval.detail>
    <!--附件-->
    <x-approval.files field="attachments" text="附件" :condition="$isStart" :file="$allData['mainData']['attachments'] ?? []" />
</x-approval-form>