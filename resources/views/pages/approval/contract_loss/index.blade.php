<x-approval-form :allData="$allData" width="900px">
    <div class="grid grid-cols-12 md:grid-cols-12 gap-3">
        <input type="hidden" name="dept_id" :value="mainData.creator_dept" :disabled="!isCreate" />
        <!--契約員-->
        <x-approval.input c="6" m="3" field="creator_name" label="契約員" disabled />
        <!--部門-->
        <x-approval.input c="6" m="3" field="creator_dept_name" label="申請部門" disabled />
        <!--申請日期-->
        <x-approval.input c="6" m="3" field="created_date" label="申請日期" disabled />        
        <!--保養員-->
        <x-approval.select c="6" m="3" field="repairerid" label="保養員" disabled="!isStart" tomselect required isColumnUser>
            <option value="">請選擇</option>
            @foreach($allData['options']['repairers'] as $id => $name)
                <option value="{{ $id }}">{{ $name }}</option>
            @endforeach
        </x-approval.select>
        <!--合約號-->
        <x-approval.input c="6" m="3" field="contract_no" label="合約號" readonly disabled="!isCreate"/>
        <!--客戶-->
        <x-approval.input c="6" m="3" field="company" label="客戶" readonly disabled="!isCreate"/>
        <!--原合約起始日-->
        <x-approval.input c="6" m="3" field="contract_start_date" label="原合約起始日" disabled />
        <!--原合約截止日-->
        <x-approval.input c="6" m="3" field="contract_end_date" label="原合約截止日" disabled />
        <!--失約截止日-->
        <x-approval.input c="6" m="3" field="loss_date" label="失約截止日" class="datepicker" disabled="!isStart" required />
        <!--是否到期-->
        <x-approval.radio-group c="6" m="4" field="is_expired" label="合約是否到期" disabled="!isStart"
            :options="[
                ['text' => '是(已到期不續約)', 'value' => 1],
                ['text' => '否(未到期而失約)', 'value' => 0],
            ]"
        />
        <!-- 失約原因區塊 -->
        <x-approval.checkbox-group c="12" m="12" field="reasons" label="失約原因" disabled="!isStart" required
            :options="[
                ['text' => '價格因素', 'value' => '價格因素'],
                ['text' => '服務品質', 'value' => '服務品質'],
                ['text' => '業主因素', 'value' => '業主因素'],
                ['text' => '小廠低價介入', 'value' => '小廠低價介入'],
                ['text' => '技術門檻', 'value' => '技術門檻'],
                ['text' => '其他原因', 'value' => '其他原因'],
            ]"
        />
        <!-- 作番號區塊 -->
        <div class="col-span-12">
            <label class="label">作番號</label>
            <div class="flex flex-wrap gap-2 mt-1">
                <template x-for="facility in mainData.facilities" :key="facility.id">
                    <span class="px-3 py-1 bg-gray-200 rounded-full text-sm" x-text="facility.facilityno"></span>
                </template>
            </div>
        </div>
        <x-approval.files field="contractor_files" c="12" m="12" label="附件" :condition="$isStart" :file="$allData['mainData']['contractor_files'] ?? []" />
        @if(in_array($currentStep, ['N5', 'N6', 'N7', 'END']))
        <!--總經理附件-->
        <x-approval.files field="chairman_files" c="12" m="12" label="總經理附件" maxFileSize="20MB" :condition="$currentStep=='N5' && ($allData['mainData']['is_charmain'] ?? false)" :file="$allData['mainData']['chairman_files'] ?? []" />
        @endif
        <x-approval.textarea c="12" m="12" field="notes" label="說明" disabled="!isStart" rows="2" placeholder="請輸入詳細說明" resize/>
    </div>
</x-approval-form>