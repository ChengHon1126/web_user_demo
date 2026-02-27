<x-approval-form :allData="$allData" width="1400px">
    <div class="md:w-[1400px] hidden"></div>
    
    <!--表頭資訊-->
    <div class="grid grid-cols-12 md:grid-cols-12 gap-4 mb-6">
        <!--申請人-->
        <x-approval.input c="4" m="4" field="creator_name" label="申請人" disabled />
        <!--部門-->
        <x-approval.input c="4" m="4" field="creator_dept_name" label="部門" disabled />
        <!--申請日期-->
        <x-approval.input c="4" m="4" field="created_date" label="申請日期" disabled />

    </div>

   
    <hr class="my-4 border-gray-300">

    <!--價審單資訊，插入iframe-->
    <div class="grid col-span-12 gap-4 mb-6">
        <div class="col-span-12">
            <iframe 
                :src="'{{ \App\Actions\Common\OldWms::get_link_iframe('mkt/pricereviewCheck.php') }}&id=' + (mainData.mid || '{{ request('mid') }}')" 
                class="w-full border-0" 
                style="height: 800px; border-radius: 8px;"
                frameborder="0"
                scrolling="auto">
            </iframe>
        </div>
    </div>

    
    
    <div class="col-span-12 overflow-x-auto">
        <h3 class="text-lg font-semibold mb-3 text-center">{{ $isStart ? '付款辦法變更對比' : '新付款辦法' }}</h3>
        
         @if ($isStart)
        <p class="text-sm text-gray-600 dark:text-gray-400 mb-3 text-center">
            提示：黃色背景表示該欄位有變更
        </p>
           @endif
         <!-- 輸入模式切換 -->
    @if ($isStart)
    <div class=" p-4 rounded-lg mb-6">
        <div class="form-control">
            <label class="label">
                <span class="label-text font-semibold">輸入模式</span>
            </label>
            <div class="flex gap-6">
                <label class="label cursor-pointer gap-2">
                    <input type="radio" 
                           name="payment_mode" 
                           class="radio radio-primary" 
                           :checked="!useAmountMode"
                           @change="useAmountMode = false; togglePaymentMode()" />
                    <span class="label-text">按比例（自動計算金額）</span>
                </label>
                <label class="label cursor-pointer gap-2">
                    <input type="radio" 
                           name="payment_mode" 
                           class="radio radio-primary" 
                           :checked="useAmountMode"
                           @change="useAmountMode = true; togglePaymentMode()" />
                    <span class="label-text">按金額（自動計算比例）</span>
                </label>
            </div>
            <label class="label">
                <span class="label-text-alt text-error">
                    💡 選擇輸入方式後，系統會自動換算另一欄位的數值
                </span>
            </label>
        </div>
    </div>
    @endif
        <table class="table table-bordered w-full text-sm">
            <thead>
                
                <tr class="bg-gray-100 dark:bg-gray-700">
                    <th class="px-3 py-2 text-center" style="width:100px">付款辦法</th>
                    <th class="px-3 py-2 text-center" style="width:80px">款別</th>
                    <th class="px-3 py-2 text-center" style="width:100px">比例 (%)</th>
                    <th class="px-3 py-2 text-center" style="width:120px">金額</th>
                    <th class="px-3 py-2 text-center" style="width:140px">收款時段</th>
                    <th class="px-3 py-2 text-center" style="width:100px">天數</th>
                    <th class="px-3 py-2 text-center" style="width:100px">票期</th>
                    <th class="px-3 py-2 text-center" style="width:90px">分幾期</th>
                    <th class="px-3 py-2 text-center" style="width:100px">元/期</th>
                    <th class="px-3 py-2 text-center" style="width:200px">備註</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="(record, index) in mainData.pay_records" :key="record.id">
                    <tr :class="isRecordChanged(index) ? 'bg-yellow-50 dark:bg-yellow-900' : ''">
                        <!-- index:0~3:"材料" ; index:4~6:"安裝"-->
                         <!-- 付款辦法 -->
                        <td class="px-2 py-2 text-center">
                            <div class="text-xs text-gray-600" x-show="index < 4" x-text="'材料'"></div>
                            <div class="text-xs text-gray-600" x-show="index >= 4" x-text="'安裝'"></div>
                        </td>
                        <!-- 款別 -->
                        <td class="px-2 py-2 text-center">
                            <div class="text-xs text-gray-600" x-text="getPayKindLabel(record.pay_kind)"></div>
                        </td>
                        
                        <!-- 比例 -->
                        <td class="px-2 py-2">
                            @if ($isStart)
                            <!-- 隐藏字段保存实际值 -->
                            <input type="hidden" 
                                   :name="`pay_records[${index}][pay_scale]`" 
                                   :value="record.pay_scale" />
                            <input type="text" 
                                   class="input input-sm w-full text-right" 
                                   :value="formatScale(record.pay_scale, index)"
                                   step="0.0001"
                                   min="0"
                                   max="100"
                                   :disabled="useAmountMode"
                                   :style="useAmountMode ? 'background-color: #e5e7eb !important;' : ''"
                                   @focus="handleScaleFocus(index)"
                                   @blur="handleScaleBlur(index)"
                                   @input="handleScaleInput($event, index)"
                                   placeholder="0" />
                            @else
                            <div class="text-right" x-text="Number(record.pay_scale).toFixed(4) + '%'"></div>
                            @endif
                        </td>
                        
                        <!-- 金額 -->
                        <td class="px-2 py-2">
                            @if ($isStart)
                            <!-- 隐藏字段保存实际值 -->
                            <input type="hidden" 
                                   :name="`pay_records[${index}][pay_amount]`" 
                                   :value="record.pay_amount" />
                            <input type="text" 
                                   class="input input-sm w-full text-right" 
                                   :value="formatAmount(record.pay_amount)"
                                   :disabled="!useAmountMode"
                                   :style="!useAmountMode ? 'background-color: #e5e7eb !important;' : ''"
                                   @input="handleAmountInput($event, index)"
                                   placeholder="0" />
                            @else
                            <div class="text-right" x-text="Number(record.pay_amount).toLocaleString('zh-TW')"></div>
                            @endif
                        </td>
                        
                        <!-- 收款時段 -->
                        <td class="px-2 py-2">
                            @if ($isStart)
                            <select :name="`pay_records[${index}][condition_name]`" 
                                    class="input input-sm w-full"
                                    x-model="record.condition_name">
                                <option value="">請選擇</option>
                                <template x-for="option in getConditionNameOptions(record.pay_kind)" :key="option">
                                    <option :value="option" x-text="option"></option>
                                </template>
                            </select>
                            @else
                            <div x-text="record.condition_name || '-'"></div>
                            @endif
                        </td>
                        
                        <!-- 天數 -->
                        <td class="px-2 py-2">
                            @if ($isStart)
                            <select :name="`pay_records[${index}][condition_date]`" 
                                    class="input input-sm w-full"
                                    x-model="record.condition_date">
                                <option value="0">0天</option>
                                <option value="10">10天</option>
                                <option value="30">30天</option>
                                <option value="60">60天</option>
                                <option value="90">90天</option>
                                <option value="120">120天</option>
                                <option value="180">180天</option>
                                <option value="270">270天</option>
                            </select>
                            @else
                            <div class="text-center" x-text="record.condition_date || '0'"></div>
                            @endif
                        </td>
                        
                        <!-- 票期 -->
                        <td class="px-2 py-2">
                            @if ($isStart)
                            <select :name="`pay_records[${index}][pay_period]`" 
                                    class="input input-sm w-full"
                                    x-model="record.pay_period">
                                <option value="">請選擇</option>
                                <option value="0">即期票或匯款</option>
                                <option value="7">7天</option>
                                <option value="30">30天</option>
                                <option value="45">45天</option>
                                <option value="60">60天</option>
                                <option value="90">90天</option>
                                <option value="120">120天</option>
                                <option value="180">180天</option>
                                <option value="1000">其他</option>
                            </select>
                            @else
                            <div class="text-center" x-text="record.pay_period || '-'"></div>
                            @endif
                        </td>
                        
                        <!-- 分幾期 -->
                        <td class="px-2 py-2">
                            @if ($isStart)
                            <input type="number" 
                                   :name="`pay_records[${index}][installment_periods]`" 
                                   class="input input-sm w-full text-center" 
                                   :value="record.installment_periods || 1"
                                   @input="record.installment_periods = $event.target.value === '' ? 1 : parseInt($event.target.value) || 1"
                                   @blur="if (!record.installment_periods || record.installment_periods === 0) record.installment_periods = 1"
                                   min="1"
                                   max="999" />
                            @else
                            <div class="text-center" x-text="record.installment_periods || '-'"></div>
                            @endif
                        </td>
                        <!-- 元/期 -->
                        <td class="px-2 py-2">
                            @if ($isStart)
                            <input type="text" 
                                   :name="`pay_records[${index}][pay_period_amount]`" 
                                   class="input input-sm w-full text-center" 
                                   :value="record.installment_periods > 0 ? formatAmount(record.pay_amount / record.installment_periods) : ''"
                                   disabled />
                            @else
                            <div class="text-center" x-text="record.installment_periods > 0 ? formatAmount(record.pay_amount / record.installment_periods) : ''"></div>
                            @endif
                        </td>
                        <!-- 備註 -->
                        <td class="px-2 py-2">
                            @if ($isStart)
                            <textarea :name="`pay_records[${index}][pay_note]`" 
                                      class="input input-sm w-full" 
                                      x-model="record.pay_note"
                                      rows="1"></textarea>
                            @else
                            <div class="text-xs" x-text="record.pay_note || '-'"></div>
                            @endif
                            <!-- 隱藏欄位 -->
                            <input type="hidden" :name="`pay_records[${index}][id]`" :value="record.id" />
                            <input type="hidden" :name="`pay_records[${index}][pay_kind]`" :value="record.pay_kind" />
                        </td>
                    </tr>
                </template>
                
                <!-- 合計行 -->
                <tr class="bg-yellow-100 dark:bg-yellow-800 font-semibold">
                    <td class="px-3 py-2 text-center">合計</td>
                    <td class="px-3 py-2 text-center"></td>
                    <td class="px-3 py-2 text-right" x-text="formatTotalScale()"></td>
                    <td class="px-3 py-2 text-right" x-text="totalAmount().toLocaleString('zh-TW')"></td>
                    <td colspan="5" class="px-3 py-2">
                        <span x-show="Math.abs(totalScale() - 1) > 0.0001" class="text-red-600 ml-2">
                            ⚠️ 總比例須為 100%
                        </span>
                        <span x-show="isStart && Math.abs(totalAmount() - originalTotalAmount) > 0.01" class="text-red-600 ml-2">
                            ⚠️ 總金額須為 <span x-text="originalTotalAmount.toLocaleString('zh-TW')"></span>
                        </span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>



    <hr class="my-4 border-gray-300">

    <!--變更原因-->
    <div class="col-span-12">
        <label class="label font-semibold text-lg">變更原因<span class="red" x-show="isStart">*</span></label>
        @if ($isStart)
        <textarea class="input w-100" 
                  name="change_reason" 
                  rows="4"
                  x-model="mainData.change_reason"
                  placeholder="請說明變更原因（必填）"
                  required></textarea>
        @else
        <textarea class="input input-gray3 cursor-default" 
                  :value="mainData.change_reason || ''"
                  rows="4"
                  disabled></textarea>
        @endif
    </div>

    <div class="text-sm text-red-600 mt-4">*非制式合約條件請載明變更原因,由處長或營業副總加簽法務協理同意</div>
    <!-- 隱藏欄位 -->
    <input type="hidden" name="mid" :value="mainData.mid" />
</x-approval-form>
