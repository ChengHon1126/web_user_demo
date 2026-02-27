<x-approval-form :allData="$allData">
    <div class="grid grid-cols-12 md:grid-cols-10 gap-2">
        <!--申請人-->
        <x-approval.input c="6" m="2" field="creator_name" label="申請人" disabled />
        <!--申請日期-->
        <x-approval.input c="6" m="2" field="created_date" label="申請日期" disabled />
        <!--合約號-->
        <x-approval.input c="6" m="2" field="contract_no" label="合約號" readonly disabled="!isCreate" />
        <!--客戶-->
        <x-approval.input c="6" m="4" field="custom" label="客戶" readonly disabled="!isCreate" />
        <!--營業人員-->
        <div class="col-span-6 md:col-span-2">
            <label class="label" x-ref="sales_id_label">營業人員</label>
            @if ($isStart)
            <select class="tomselect" name="sales_id" x-ref="sales_id" @change="specSelect('sales_id')">
                <template x-for="(name, id) in options.sales" :key="id">
                    <option :value="id" x-text="name"></option>
                </template>
            </select>
            @else
            <input class="input input-gray3" :value="mainData.sales_name" disabled />
            @endif
        </div>
        <!--工勘人員-->
        <div class="col-span-6 md:col-span-2">
            <label class="label" x-ref="warehouse_id_label">工勘人員</label>
            @if ($isStart)
            <select class="tomselect" name="warehouse_id" x-ref="warehouse_id" @change="specSelect('warehouse_id')">
                <template x-for="(name, id) in options.warehouse" :key="id">
                    <option :value="id" x-text="name"></option>
                </template>
            </select>
            @else
            <input class="input input-gray3" :value="mainData.warehouse_name" disabled />
            @endif
        </div>
        <!--更改原因-->
        <x-approval.select c="12" m="2" field="change_type" label="更改原因" disabled="!isStart">
            <option value="">請選擇</option>
            <option value="1">尚未到廠</option>
            <option value="2">天災影響</option>
            <option value="3">現場反映臨時狀況</option>
            <option value="99">其他</option>
        </x-approval.select>
        <!--更改原因-->
        <x-approval.input c="12" m="4" field="change_reason" label="其他原因" disabled="!isStart" />
    </div>
    <x-approval.title text="要更改日期的作番">
        @if($isStart)
        <label class="checkbox-wrapper">
            <input type="checkbox" value="1" x-model="syncAllDates" @change="syncAllDates && syncDates(detailItems[0]?.changed_date)"/>
            <span class="text-sm">勾選同步所有更改日期</span>
        </label>
        @else
        <button type="button" class="btn btn-sm btn-gray gap-0" @click="copyTable(false)">複製表格</button>
        @endif
    </x-approval.title>
    <x-approval.detail>
        <template x-for="(item, idx) in detailItems" :key="idx">
            <div class="d-item grid grid-cols-15 md:grid-cols-15 gap-2 relative" :data-idx="idx">
                <!--作番號-->
                <div class="col-span-5 md:col-span-3">
                    <label class="label">作番號</label>
                    <input type="text" class="input w-full cursor-default input-gray3" :value="detailItems[idx].facility_no" :name="`detail[${idx}][facility_no]`" readonly :disabled="!isCreate" />
                    <input type="hidden" :value="detailItems[idx].wip_id" :name="`detail[${idx}][wip_id]`" />
                </div>
                <!--原始日期-->
                <div class="col-span-5 md:col-span-6">
                    <label class="label">原始日期</label>
                    <input type="text" class="input w-full cursor-default input-gray3" :value="detailItems[idx].original_date" :name="`detail[${idx}][original_date]`" readonly :disabled="!isCreate" />
                </div>
                <!--更改日期-->
                <div class="col-span-5 md:col-span-6">
                    <label class="label">更改日期 <small class="gray2 {{ $isStart ? '' : 'hidden' }}">(不更改則不填寫)</small></label>
                    <input type="text" class="input w-full !cursor-text datepicker {{!$isStart ? 'input-gray3' : ''}}" :name="`detail[${idx}][changed_date]`" x-model="detailItems[idx].changed_date" placeholder="範例：2025-01-01"
                            @input="idx === 0 && syncAllDates ? syncDates($event.target.value) : null" :disabled="!isStart"/>
                </div>
            </div>
        </template>
    </x-approval.detail>
</x-approval-form>