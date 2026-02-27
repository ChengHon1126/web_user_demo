<x-approval-form :allData="$allData">
    <div class="grid grid-cols-12 md:grid-cols-12 gap-2">
        <input type="hidden" name="id" :value="mainData.issue.id" :disabled="!isCreate" />
        <!--領用/歸還-->
        <x-approval.radio-group2 c="12" m="12" field="action_type" disabled="!isStart"
            :options="[
                ['text' => '領用', 'value' => 'issue'],
                ['text' => '歸還', 'value' => 'return'],
            ]"
        />
        <!--領用日期-->
        <x-approval.input c="6" m="6" field="issue_date" class="datepicker" Xlabel="(mainData.action_type=='issue'?'領用':'歸還')+'日期'" disabled="!isStart" required />
        <!--領用人-->
        <x-approval.select c="6" m="6" field="user_id"  Xlabel="(mainData.action_type=='issue'?'領用':'歸還')+'人'" disabled="!isStart" required tomselect isColumnUser>
            <option value="">請選擇</option>
            @foreach($allData['options']['users'] as $key => $user)
                <option value="{{ $user['id'] }}">{{ $user['display_name'] }}</option>
            @endforeach
        </x-approval.select>
        <!--工具-->
        <div class="col-span-12">
            <x-approval.detail label="工具">
                <template x-for="(item, idx) in mainData.tools" :key="idx">
                    <div class="d-item grid grid-cols-3 md:grid-cols-3 gap-2 relative" :data-idx="idx">
                        <input type="hidden" :name="`tools[${idx}][id]`" x-model="mainData.tools[idx].id" :disabled="!isStart" />
                        <!--名稱-->
                        <x-approval.input c="1" m="1" field="tools[idx].name" Xname="`tools[${idx}][name]`" label="名稱" disabled />
                        <!--規格-->
                        <x-approval.input c="1" m="1" field="tools[idx].spec" Xname="`tools[${idx}][spec]`" label="規格" disabled />
                        <!--領用數量-->
                        <x-approval.input c="1" m="1" field="tools[idx].item_no" Xname="`tools[${idx}][item_no]`" Xlabel="(mainData.action_type=='issue'?'領用':'歸還')+'數量'" type="number" disabled="!isStart" />
                    </div>
                </template>
            </x-approval.detail>
        </div>
        <!--原因-->
        <x-approval.textarea c="12" m="12" field="remark" label="原因" disabled="!isStart" required resize rows="2" />
        <!--附件-->
        <x-approval.files c="12" m="12" field="attachments" label="附件" :condition="$isStart" :file="$allData['mainData']['attachments'] ?? []" />
    </div>
</x-approval-form>