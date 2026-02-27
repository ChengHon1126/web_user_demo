<x-approval-form :allData="$allData" width="1200px">
    <div class="flex flex-col md:flex-row gap-2">
        <div class="flex-6 grid grid-cols-12 md:grid-cols-30 gap-2">
            <input type="hidden" name="contract_no" :value="mainData.contract_no" :disabled="!isCreate" />
            <input type="hidden" name="area_no" :value="mainData.area_no" :disabled="!isCreate" />
            <input type="hidden" name="dept_id" :value="mainData.creator_dept" :disabled="!isCreate" />
            <input type="hidden" name="BizPartnerName" :value="mainData.BizPartnerName" :disabled="!isStart" />
            <input type="hidden" name="total_cost" :value="mainData.total_cost" :disabled="!isStart" />
            @if ($isStart)
                <input type="hidden" name="total_over_cost" :value="mainData.total_over_cost" />
            @endif

            <!--外包承攬合約號-->
            <x-approval.input c="6" m="7" field="outsourcing_contract_no" label="外包承攬合約號" readonly disabled="!isStart"
                x-class="detailItems.every(item => !item.type) ? '!text-red-600 input-error' : ''" />
            <!--客戶-->
            <x-approval.input c="6" m="{{ $allData['canviewCost'] ? 11 : 15 }}" field="custom" label="客戶" readonly
                disabled="!isCreate" />
            <!--承攬總金額(未稅)-->
            <x-approval.input c="6" m="4" field="total_without_tax" label="總金額(未稅)" readonly disabled="!isStart" />
            <!--承攬總金額(含稅)-->
            <x-approval.input c="6" m="4" field="total_with_tax" label="總金額(含稅)" readonly disabled="!isStart" />
            @if ($allData['canviewCost'])
                <!--總成本-->
                <x-approval.input c="6" m="4" field="total_cost" :withName="false" label="總成本" readonly
                    disabled="!isStart" />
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
            <div class="col-span-6 md:col-span-4">
                <label class="label">超過牌價</label>
                <div class="flex w-full gap-2 h-[36px] items-center">
                    <label class="checkbox-wrapper flex-wrap">
                        <input type="radio" name="total_over_price" @disabled(!$isStart)
                            x-model="mainData.total_over_price" value="1" />
                        <span class="text-sm">是</span>
                    </label>
                    <label class="checkbox-wrapper flex-wrap">
                        <input type="radio" name="total_over_price" @disabled(!$isStart)
                            x-model="mainData.total_over_price" value="0" />
                        <span class="text-sm">否</span>
                    </label>
                </div>
            </div>
            <!--超過成本-->
            <div class="col-span-6 md:col-span-4">
                <label class="label">超過成本</label>
                <div class="flex w-full gap-2 h-[36px] items-center">
                    <div class="input input-gray3 text-center pointer-events-none w-full"
                        :class="mainData.total_over_cost == 1 ? '!text-red-600' : ''">
                        <span x-text="mainData.total_over_cost == 1 ? '是' : '否'"></span>
                    </div>
                </div>
            </div>
            @if ($allData['canviewCost'])
                <!--價審連結-->
                <div class="col-span-6 md:col-span-4">
                    <label class="label">價審</label>
                    <div class="flex w-full gap-2 h-[36px] items-center">
                        <template x-if="mainData.priceLink">
                            <a :href="mainData.priceLink" target="_blank" class="btn btn-sm btn-primary">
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
    <x-approval.body :text="'承攬廠商'" c="12" m="30" :border="true">
        <!--承攬廠商-->
        <div class="col-span-6 md:col-span-9">
            <label class="label">廠商</label>
            @if ($isStart)
                <select class="tomselect" name="BizPartnerId" x-model="mainData.BizPartnerId"
                    @change="onSupplierChange($event.target.value)">
                    <option value="">請選擇</option>
                    <template x-for="(Biz, index) in options.partners" :key="index">
                        <option :value="Biz.BizPartnerId" x-text="Biz.BizPartnerName"></option>
                    </template>
                </select>
            @else
                <input class="input input-gray3" :value="mainData.BizPartnerName" disabled />
            @endif
        </div>
        <!--統一編號-->
        <x-approval.input c="6" m="4" field="BizPartnerId" :withName="false" label="統一編號" readonly
            disabled="!isStart" />
        <!--聯絡人-->
        <x-approval.input c="6" m="4" field="LinkMan" label="聯絡人" disabled="!isStart" placeholder="必填" />
        <!--電話-->
        <x-approval.input c="6" m="4" field="WorkTelNo" label="電話" disabled="!isStart" placeholder="必填" />
        <!--地址-->
        <x-approval.input c="6" m="9" field="ContactAddress" label="地址" disabled="!isStart" placeholder="必填" />
    </x-approval.body>
</x-approval-form>
