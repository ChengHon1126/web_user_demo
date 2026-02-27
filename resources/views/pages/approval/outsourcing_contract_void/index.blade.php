<x-approval-form :allData="$allData" width="1300px">
    @if($isCreate && $allData['mainData']['org_is_void'])
        <x-approval.nopermission text="此合約已作廢" />
    @endif
    <div class="grid grid-cols-12 md:grid-cols-12 gap-2">
        <input type="hidden" name="org_id" :value="mainData.org_id" :disabled="!isCreate" />
        <!--申請日期-->
        <x-approval.input c="6" m="2" field="created_date" label="申請日期" disabled />
        <!--申請部門-->
        <x-approval.input c="6" m="2" field="creator_dept_name" label="申請部門" disabled />
        <!--申請人-->
        <x-approval.input c="6" m="2" field="creator_name" label="申請人" disabled />
        <!--作廢原因-->
        <x-approval.select c="12" m="6" field="void_type" label="作廢原因" disabled="!isStart" required>
            <option value="">請選擇</option>
            <option value="1">外包承攬廠商改自裝</option>
            <option value="99">其他</option>
        </x-approval.select>
        <!--更改說明-->
        <x-approval.textarea c="12" m="12" field="void_reason" label="說明" disabled="!isStart" rows="2" resize required/>
       
        @if(in_array($currentStep, ['N3','N4','N5','N6','N7','N8','N9','END']) && in_array(auth()->id(), $currentUsersId) )
        <!--財務負責人-->
        <x-approval.select c="12" m="12" field="accounting_id" label="財務負責人" disabled="currentStep!='N3'" required isColumnUser>
            <option value="">請選擇</option>
            @foreach($allData['options']['accounting'] as $val)
            <option value="{{$val['id']}}">{{$val['name']}}({{$val['account_id']}})</option>
            @endforeach
        </x-approval.select>
        @else
        <input type="hidden" name="accounting_id" :value="mainData.accounting_id" />
        @endif
        
        @if(in_array($currentStep, ['N9','END']))
        <!--是否折讓-->
        <x-approval.radio-group c="6" m="1" field="is_discount" label="是否折讓" disabled="currentStep!='N9'" required
            :options="[
                ['text' => '是', 'value' => 1],
                ['text' => '否', 'value' => 0],
            ]"
        />
        <!--折讓編號-->
        <x-approval.input c="6" m="2" field="discount_number" label="折讓單號" disabled="currentStep!='N9'" xShow="mainData.is_discount==1" required/>
        @endif
        <!--作廢合約-->
        <x-approval.title c="12" m="12" text="作廢合約" />
        <x-approval.iframe c="12" m="12" src="/request/{{ $allData['mainData']['uuid'] }}" disabled />
    </div>
</x-approval-form>