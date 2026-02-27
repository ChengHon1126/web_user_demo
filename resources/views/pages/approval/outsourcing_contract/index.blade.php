<x-approval-form :allData="$allData" width="1200px">

    {{-- 是否作廢 --}}
    @if($allData['mainData']['is_void'])
    <div class="w-full bg-[#f15a5a] text-white p-2 rounded-lg text-center ft16">已作廢</div>
    @endif


    {{-- 是否為變更合約 --}}
    @if($allData['mainData']['is_change'])
    
    <input type="hidden" name="org_id" :value="mainData.org_id" :disabled="!isCreate" />
    <x-approval.title text="原合約" />
    <div class="flex-6 grid grid-cols-12 md:grid-cols-12 gap-2">
        <!--原合約-->
        <x-approval.iframe c="12" m="12" src="/request/{{ $allData['mainData']['uuid'] }}" disabled  />

        @if(in_array($currentStep, ['N3','N4','N5','N6','N7','N8','N9','N10','END']) && in_array(auth()->id(), $currentUsersId) )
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
        
        @if(in_array($currentStep, ['N10','END']))
            <!--是否折讓-->
            <x-approval.radio-group c="6" m="1" field="is_discount" label="是否折讓" disabled="currentStep!='N10'" required
                :options="[
                    ['text' => '是', 'value' => 1],
                    ['text' => '否', 'value' => 0],
                ]"
            />
            <!--折讓編號-->
            <x-approval.input c="6" m="2" field="discount_number" label="折讓單號" disabled="currentStep!='N10'" xShow="mainData.is_discount==1" required/>
        @endif
        <!--變更原因-->
        <x-approval.select c="12" m="12" field="change_type" label="變更原因" disabled="!isStart" required>
            <option value="">請選擇</option>
            <option value="1">更換承攬廠商</option>
            <option value="2">增減作番</option>
            <option value="3">修正規格及金額</option>
            <!-- <option value="99">其他</option> -->
        </x-approval.select>
        <!--更改說明-->
        <x-approval.textarea c="12" m="12" field="change_reason" label="說明" disabled="!isStart" rows="2" resize/>
    </div>
    <hr class="my-4 border-gray-300" />
    <x-approval.title text="新合約" />
    @endif

    <!--表頭-->
    <!-- <div class="w-full bg-[#e55353] text-white p-2 rounded text-center ft16">已作廢</div> -->
    <div class="flex flex-col md:flex-row gap-2">

        <div class="flex-6 grid grid-cols-12 md:grid-cols-30 gap-2">
            <input type="hidden" name="is_change" :value="mainData.is_change" :disabled="!isCreate" />
            <input type="hidden" name="contract_no" :value="mainData.contract_no" :disabled="!isCreate" />
            <input type="hidden" name="area_no" :value="mainData.area_no" :disabled="!isCreate" />
            <input type="hidden" name="dept_id" :value="mainData.creator_dept" :disabled="!isCreate" />
            <input type="hidden" name="BizPartnerName" :value="mainData.BizPartnerName" :disabled="!isStart" />
            <input type="hidden" name="total_cost" :value="mainData.total_cost" :disabled="!isStart" />
            @if($isStart)
            <input type="hidden" name="total_over_cost" :value="mainData.total_over_cost" />
            @endif
            
            <!--外包承攬合約號-->
            <x-approval.input c="6" m="7" field="outsourcing_contract_no" label="外包承攬合約號" readonly disabled="!isStart" x-class="detailItems.every(item => !item.type) ? '!text-red-600 input-error' : ''" />
            <!--客戶-->
            <x-approval.input c="6" m="{{$allData['canviewCost']?11:15}}" field="custom" label="客戶" readonly disabled="!isCreate" />
            <!--承攬總金額(未稅)-->
            <x-approval.input c="6" m="4" field="total_without_tax" label="總金額(未稅)" readonly disabled="!isStart" />
            <!--承攬總金額(含稅)-->
            <x-approval.input c="6" m="4" field="total_with_tax" label="總金額(含稅)" readonly disabled="!isStart" />            
            @if($allData['canviewCost'])
            <!--總成本-->
            <x-approval.input c="6" m="4" field="total_cost" :withName="false" label="總成本" class="no-print" readonly disabled="!isStart" />
            @endif
            <!--作番分區-->
            <x-approval.input c="6" m="4" field="area_no_name" label="作番分區" readonly disabled="!isStart" />
            <!--合約種類-->
            <x-approval.input c="6" m="4" field="contract_type_name" label="合約種類" readonly disabled="!isStart" />
            <!--申請日期-->
            <x-approval.input c="6" m="6" field="created_date" label="申請日期" disabled />
            <!--申請部門-->
            <x-approval.input c="6" m="8" field="creator_dept_name" label="申請部門" disabled />
            <!--申請人-->
            <x-approval.input c="6" m="8" field="creator_name" label="申請人" disabled />
            <!--工程地址-->
            <x-approval.input c="12" m="18" field="address" label="工程地址" disabled="!isStart" placeholder="必填" />            
            <!--超過牌價-->
            <x-approval.radio-group c="6" m="4" field="total_over_price" label="超過牌價" disabled="!isStart"
                :options="[
                    ['text' => '是', 'value' => 1],
                    ['text' => '否', 'value' => 0],
                ]"
            />
            <!--超過成本-->
            <div class="col-span-6 md:col-span-4 no-print">
                <label class="label">超過成本</label>
                <div class="flex w-full gap-2 h-[36px] items-center">
                    <div class="input input-gray3 text-center pointer-events-none w-full"
                        :class="mainData.total_over_cost == 1 ? '!text-red-600' : ''">
                        <span x-text="mainData.total_over_cost == 1 ? '是' : '否'"></span>
                    </div>
                </div>
            </div>
            @if($allData['canviewCost'])
            <!--價審連結-->
            <div class="col-span-6 md:col-span-4 no-print">
                <label class="label">價審</label>
                <div class="flex w-full gap-2 h-[36px] items-center">                    
                    <template x-if="mainData.priceLink">
                        <a :href="mainData.priceLink" 
                        target="_blank" 
                        class="btn btn-sm btn-primary">
                            價審連結
                        </a>
                    </template>
                    <template x-if="!mainData.priceLink">
                        <span class="input input-gray3">無價審</span>
                    </template>
                </div>
            </div>
            @endif
        </div>
        <div class="flex-3">
            <x-approval.textarea c="12" m="14" field="remark" label="備註" disabled="!isStart" rows="7" />
        </div>
    </div>
    <x-approval.body c="12" m="30" label="承攬廠商" :border="true">
        <!--承攬廠商-->
        <div class="col-span-6 md:col-span-9">
            <label class="label">廠商</label>
            @if ($isStart)
            <select class="tomselect" name="BizPartnerId" x-model="mainData.BizPartnerId" @change="onSupplierChange($event.target.value)">
                <option value="">請選擇</option>
                <template x-for="(Biz, index) in options.partners" :key="index">
                    <option :value="Biz.BizPartnerId" x-text="Biz.BizPartnerName"></option>
                </template>
            </select>
            @else
            <input class="input input-gray3 w-full" :value="mainData.BizPartnerName" disabled />
            @endif
        </div>
        <!--統一編號-->
        <x-approval.input c="6" m="4" field="BizPartnerId" :withName="false" label="統一編號" readonly disabled="!isStart"/>
        <!--聯絡人-->
        <x-approval.input c="6" m="4" field="LinkMan" label="聯絡人" disabled="!isStart" placeholder="必填"/>
        <!--電話-->
        <x-approval.input c="6" m="4" field="WorkTelNo" label="電話" disabled="!isStart" placeholder="必填"/>
        <!--地址-->
        <x-approval.input c="6" m="9" field="ContactAddress" label="地址" disabled="!isStart" placeholder="必填"/>
    </x-approval.body>
    <!--明細-->
    <x-approval.title label="明細">
        @if($isStart)
        <button type="button" class="btn btn-sm btn-accent gap-0" @click="updateSpecs()" x-show="selectedRows.length > 0" x-cloak>
            更新規格
        </button>
        <button type="button" class="btn btn-sm btn-primary gap-0" @click="copyRows()" x-show="selectedRows.length > 0" x-cloak>
            複製 (<span x-text="selectedRows.length"></span>)
        </button>
        <button type="button" class="btn btn-sm btn-purple gap-0" @click="deleteNoneRows()" x-show="getNoneRowsCount() > 0" x-cloak>
            刪除未填寫列 (<span x-text="getNoneRowsCount()"></span>)
        </button>
        <button type="button" class="btn btn-sm btn-error gap-0" style="display:none" @click="deleteSelectedRows()" x-show="selectedRows.length > 0" x-cloak>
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
            @if($allData['mainData']['contract_type_name'] == '汰改')
            <div class="d-item grid grid-cols-3 md:grid-cols-69 gap-x-2 relative" :data-idx="idx">
            @else
            <div class="d-item grid grid-cols-3 md:grid-cols-65 gap-x-2 relative" :data-idx="idx">
            @endif
                <!--項次-->
                <x-approval.no :c="3" :m="2" />
                <!--作番號-->
                <div class="col-span-1 md:col-span-6">
                    <label class="label">作番號</label>
                    <input type="text" class="input w-full cursor-default text-center px-0 input-gray3" :value="detailItems[idx].facility_no" :name="`detail[${idx}][facility_no]`" readonly :disabled="!isStart" />
                    <input type="hidden" :value="detailItems[idx].wip_id" :name="`detail[${idx}][wip_id]`" :disabled="!isStart" />
                </div>
                <!--規格-->
                <div class="col-span-2 md:col-span-12">
                    <label class="label">規格</label>
                    <input type="text" class="input w-full cursor-default input-gray3 text-center px-0 ft12" :value="detailItems[idx].spec" :name="`detail[${idx}][spec]`" readonly :disabled="!isStart" />
                </div>
                <!--汰改種類-->
                <div class="col-span-1 md:col-span-4" x-show="mainData.contract_type_name == '汰改'">
                    <label class="label">汰改種類</label>
                    <input type="text" class="input w-full cursor-default input-gray3 text-center px-0 ft12" :value="detailItems[idx].renovate_name" :name="`detail[${idx}][renovate_name]`" readonly :disabled="!isStart" />
                </div>
                <!--發包種類-->
                <div class="col-span-1 md:col-span-4">
                    <label class="label">發包種類</label>
                    <div>
                        @if($isStart)
                        <select class="select input justify-center w-full text-center px-0 ft13"
                            :name="`detail[${idx}][type]`"                            
                            @change="onTypeChange(idx)"
                            x-model="detailItems[idx].type">
                            <option value="">請選擇</option>
                            <template x-for="option in getOptions(idx)"
                                :key="option.value">
                                <option :value="option.value"
                                    :selected="detailItems[idx].type === option.value"
                                    x-text="option.label"></option>
                            </template>
                        </select>
                        @else
                        <input type="text" class="input w-full cursor-default input-gray3 text-center px-0 ft13" :value="detailItems[idx].type"  disabled />
                        @endif
                    </div>
                </div>
                <!--金額(未稅)-->
                <div class="col-span-1 md:col-span-5">
                    <label class="label">金額(未稅)</label>
                    <input type="text" class="input w-full text-center !cursor-text text-center px-0 input-gray3" :name="`detail[${idx}][price_without_tax]`" 
                            x-model="detailItems[idx].price_without_tax" 
                            @input="idx === 0 && syncAllDates ? syncDates($event.target.value) : null" readonly :disabled="!isStart"/>
                </div>
                <!--金額(含稅)-->
                <div class="col-span-1 md:col-span-5">
                    <label class="label">金額(含稅)</label>
                    <input type="text" class="input w-full text-center !cursor-text text-center px-0 {{!$isStart ? 'input-gray3' : ''}}" :name="`detail[${idx}][price_with_tax]`" 
                            x-model="detailItems[idx].price_with_tax" placeholder="必填"
                            @input="calculatePaymentAmounts(idx)" 
                            @input="idx === 0 && syncAllDates ? syncDates($event.target.value) : null" :disabled="!isStart"/>
                </div>
                <!--超過成本-->
                <div class="col-span-1 md:col-span-5 no-print">
                    <label class="label">超過成本</label>
                    <div class="flex flex-col items-center justify-center h-[36px] input w-full input-gray3 text-center px-0 text-center gap-0 leading-[15px]">
                        <span 
                            :class="detailItems[idx].over_cost == '否' ? '!text-green-500' : '!text-red-600'"
                            x-text="detailItems[idx].over_cost"
                        ></span>
                        @if($allData['canviewCost'])
                        <span class="ft13" x-show="detailItems[idx].cost_limit>=0" x-text="Math.round(detailItems[idx].cost_limit || 0)"></span>
                        @endif
                        <input type="hidden" :value="detailItems[idx].over_cost" :name="`detail[${idx}][over_cost]`" :disabled="!isStart" />
                        <input type="hidden" :value="detailItems[idx].cost_limit" :name="`detail[${idx}][cost_limit]`" :disabled="!isStart" />
                    </div>
                </div>
                <!--第一次-->
                <div class="col-span-1 md:col-span-8">
                    <label class="label">第一次金額</label>
                    <div class="flex relative">
                        <select class="tomselect2 input flex-[0_0_45px] text-center px-0 rounded-r-none !bg-[#efefef]"
                            :name="`detail[${idx}][first_payment]`"
                            x-model="detailItems[idx].first_payment" disabled>
                            <option value="0">0%</option>
                            <option value="10" :selected="detailItems[idx].first_payment == '10'">10%</option>
                            <option value="20" :selected="detailItems[idx].first_payment == '20'">20%</option>
                            <option value="30" :selected="detailItems[idx].first_payment == '30'">30%</option>
                            <option value="40" :selected="detailItems[idx].first_payment == '40'">40%</option>
                            <option value="50" :selected="detailItems[idx].first_payment == '50'">50%</option>
                            <option value="60" :selected="detailItems[idx].first_payment == '60'">60%</option>
                            <option value="70" :selected="detailItems[idx].first_payment == '70'">70%</option>
                            <option value="80" :selected="detailItems[idx].first_payment == '80'">80%</option>
                            <option value="90" :selected="detailItems[idx].first_payment == '90'">90%</option>
                            <option value="100" :selected="detailItems[idx].first_payment == '100'">100%</option>
                        </select>
                        <input type="hidden" :name="`detail[${idx}][first_payment]`" :value="detailItems[idx].first_payment" :disabled="!isStart" />
                        <input type="text" 
                            class="input w-full px-0 text-center input-gray3 border-l-0 rounded-l-none"
                            :name="`detail[${idx}][first_payment_amount]`" 
                            x-model="detailItems[idx].first_payment_amount" 
                            readonly :disabled="!isStart"/>
                    </div>
                </div>
                <!--第一次-->
                <div class="col-span-1 md:col-span-8">
                    <label class="label">第二次金額</label>
                    <div class="flex relative">
                        <select class="tomselect2 input flex-[0_0_45px] text-center px-0 rounded-r-none !bg-[#efefef]"
                            :name="`detail[${idx}][second_payment]`"
                            x-model="detailItems[idx].second_payment" disabled>
                            <option value="0">0%</option>
                            <option value="10" :selected="detailItems[idx].second_payment == '10'">10%</option>
                            <option value="20" :selected="detailItems[idx].second_payment == '20'">20%</option>
                            <option value="30" :selected="detailItems[idx].second_payment == '30'">30%</option>
                            <option value="40" :selected="detailItems[idx].second_payment == '40'">40%</option>
                            <option value="50" :selected="detailItems[idx].second_payment == '50'">50%</option>
                            <option value="60" :selected="detailItems[idx].second_payment == '60'">60%</option>
                            <option value="70" :selected="detailItems[idx].second_payment == '70'">70%</option>
                            <option value="80" :selected="detailItems[idx].second_payment == '80'">80%</option>
                            <option value="90" :selected="detailItems[idx].second_payment == '90'">90%</option>
                            <option value="100" :selected="detailItems[idx].second_payment == '100'">100%</option>
                        </select>
                        <input type="hidden" :name="`detail[${idx}][second_payment]`" :value="detailItems[idx].second_payment" :disabled="!isStart" />
                        <input type="text" 
                            class="input w-full px-0 text-center input-gray3 border-l-0 rounded-l-none"
                            :name="`detail[${idx}][second_payment_amount]`" 
                            x-model="detailItems[idx].second_payment_amount" 
                            readonly :disabled="!isStart"/>
                    </div>
                </div>
                <!--第一次-->
                <div class="col-span-1 md:col-span-8">
                    <label class="label">第三次金額</label>
                    <div class="flex relative">
                        <select class="tomselect2 input flex-[0_0_45px] text-center px-0 rounded-r-none !bg-[#efefef]"
                            :name="`detail[${idx}][third_payment]`"
                            x-model="detailItems[idx].third_payment" disabled>
                            <option value="0">0%</option>
                            <option value="10" :selected="detailItems[idx].third_payment == '10'">10%</option>
                            <option value="20" :selected="detailItems[idx].third_payment == '20'">20%</option>
                            <option value="30" :selected="detailItems[idx].third_payment == '30'">30%</option>
                            <option value="40" :selected="detailItems[idx].third_payment == '40'">40%</option>
                            <option value="50" :selected="detailItems[idx].third_payment == '50'">50%</option>
                            <option value="60" :selected="detailItems[idx].third_payment == '60'">60%</option>
                            <option value="70" :selected="detailItems[idx].third_payment == '70'">70%</option>
                            <option value="80" :selected="detailItems[idx].third_payment == '80'">80%</option>
                            <option value="90" :selected="detailItems[idx].third_payment == '90'">90%</option>
                            <option value="100" :selected="detailItems[idx].third_payment == '100'">100%</option>
                        </select>
                        <input type="hidden" :name="`detail[${idx}][third_payment]`" :value="detailItems[idx].third_payment" :disabled="!isStart" />
                        <input type="text" 
                            class="input w-full px-0 text-center input-gray3 border-l-0 rounded-l-none"
                            :name="`detail[${idx}][third_payment_amount]`" 
                            x-model="detailItems[idx].third_payment_amount" 
                            readonly :disabled="!isStart"/>
                    </div>
                </div>
                @if ($isStart)
                <div class="col-span-1 md:col-span-2">
                    <label class="label">　</label>
                    <div class="flex items-center h-[36px] ">
                        <label class="checkbox-wrapper">
                            <input type="checkbox" 
                                :value="idx" 
                                x-model="selectedRows" 
                                @change="updateSelectAllState()" />
                        </label>
                    </div>
                </div>
                @endif
                <div class="red pl-9 md:col-span-65" x-text="detailItems[idx].error"></div>
            </div>
        </template>
    </x-approval.detail>
    <!--附件-->
    
    <div class="flex-6 grid grid-cols-12 md:grid-cols-12 gap-2">
        <x-approval.files field="attachments" c="12" m="12" label="附件" :condition="$isStart" :file="$allData['mainData']['attachments'] ?? []" />
    </div>
    
    @if(!$approvalIframe && $currentStep=='END' && !$allData['mainData']['is_change']&& !$allData['mainData']['is_void'])
    <div class="flex gap-2">
        <a href="/approval/outsourcing_contract?id={{ $allData['mainData']['id'] }}" target="_blank" class="btn btn-sm btn-warning gap-0 w-20 mt-2 no-print" >
            申請變更
        </a>
        <a href="/approval/outsourcing_contract_void?id={{ $allData['mainData']['id'] }}" target="_blank" class="btn btn-sm btn-purple gap-0 w-20 mt-2 no-print" >
            申請作廢
        </a>
    </div>
    @endif
</x-approval-form>