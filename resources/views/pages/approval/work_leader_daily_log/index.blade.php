<x-approval-form :allData="$allData" width="1200px">
    <div class="grid grid-cols-12 md:grid-cols-11 gap-2">
        <input type="hidden" name="area_no" :value="mainData.creator_area_no" :disabled="!isCreate" />
        <input type="hidden" name="dept_id" :value="mainData.creator_dept" :disabled="!isCreate" />
        <input type="hidden" name="identity_type" :value="mainData.identity_type" :disabled="!isStart" />
        <!--申報日期-->
        <x-approval.input c="6" m="2" field="apply_date" label="申報日期" class="datepicker" disabled="!isStart" />
        <!--填寫日期-->
        <x-approval.input c="6" m="2" field="created_date" label="填寫日期" disabled />
        <!--填寫人-->
        <x-approval.input c="6" m="2" field="creator_name" label="填寫人" disabled />
        <!--身分-->
        <x-approval.input c="6" m="2" field="identity_type_name" label="身分" disabled />
        <!--部門-->
        <x-approval.input c="6" m="2" field="creator_dept_name" label="部門" disabled />
        <!--地區-->
        <x-approval.input c="3" m="1" field="creator_area_name" label="地區" disabled />
        <!--明細-->
        <x-approval.title c="12" m="11" label="明細">
            @if($isStart)
            <div class="flex justify-center items-center btn btn-sm cursor-pointer" @click="addDetail(mainData.details, others.details_empty)">新增項目</div>
            @endif
        </x-approval.title>
        <x-approval.detail c="12" m="11">
            <template x-for="(item, idx) in mainData.details" :key="idx">
                <div class="d-item grid grid-cols-3 md:grid-cols-30 gap-x-2 relative" :data-idx="idx">
                    <input type="hidden" :name="`details[${idx}][wip_id]`" x-model="mainData.details[idx].wip_id" :disabled="!isStart" />
                    <!--項次-->
                    <x-approval.no c="3" m="1" />
                    <!--作番號-->
                    @if($isStart)
                    <x-approval.select c="3" m="3" label="作番號" field="details[idx].facility_no" Xname="`details[${idx}][facility_no]`" disabled="!isStart" tomselect xChange="updateCustom(idx)">
                        <option value="">請選擇</option>
                        @foreach ($allData['options']['my_facility_no'] as $wip)
                            <option value="{{ $wip->facility_no }}" data-custom="{{ $wip->custom }}" 
                                :selected="item.facility_no == '{{ $wip->facility_no }}'">
                                {{ $wip->facility_no }}
                            </option>
                        @endforeach
                    </x-approval.select>
                    @else
                    <x-approval.input c="3" m="3" label="作番號" field="details[idx].facility_no" Xname="`details[${idx}][facility_no]`" disabled />
                    @endif
                    <!--客戶名稱-->
                    <x-approval.input c="3" m="4" label="客戶名稱" field="details[idx].custom" Xname="`details[${idx}][custom]`" readonly disabled="!isStart"/>
                    <!--作業內容代碼-->
                    <x-approval.select c="3" m="10" label="作業內容代碼" field="details[idx].work_no" Xname="`details[${idx}][work_no]`" disabled="!isStart" >
                        <option value="">請選擇</option>
                        @if($allData['mainData']['identity_type'] == 1)
                        <option value="G01">G01 工地勘察及樓高資料維護</option>
                        <option value="G02">G02 依表單丈量現地尺寸</option>
                        <option value="G03">G03 勘查資料維護/汰改勘數據資料繪圖製作及相關資料上傳</option>
                        <option value="G04">G04 出貨協調會參加</option>
                        <option value="G05">G05 出貨前協調工地貨物堆放場地</option>
                        @else
                        <option value="X01">X01 工勘及組長共同出貨至現場，交接工程注意事項</option>
                        <option value="X02">X02 工程進度管理及工地問題反饋品保協調處理</option>
                        <option value="X03">X03 工地現場工進會議參加</option>
                        <option value="X04">X04 部品追蹤(欠料、錯件)</option>
                        <option value="X05">X05 鐵塊(載重測試用)，配合官檢</option>
                        <option value="X06">X06 工地抽查(勞安衛或進度)</option>
                        @endif
                    </x-approval.select>
                    @if($allData['mainData']['identity_type'] == 1)
                    <!--工勘狀態-->
                    <x-approval.select c="3" m="5" label="工勘狀態" field="details[idx].site_status" Xname="`details[${idx}][site_inspection_status]`" disabled="!isStart" >
                        <option value="">請選擇</option>
                        <template x-for="(label, key) in mainData.details[idx].site_status_options" :key="key">
                            <option :value="key" x-text="label"></option>
                        </template>
                    </x-approval.select>
                    @else
                    <!--電梯狀態-->
                    <x-approval.select c="3" m="5" label="電梯狀態" field="details[idx].elevator_status" Xname="`details[${idx}][elevator_status]`" disabled="!isStart" >
                        <option value="">請選擇</option>
                        @foreach ($allData['options']['elevator_status'] as $key => $value)
                        <option :value="{{ $key }}" :selected="item.elevator_status == '{{ $key }}'">{{ $value }}</option>
                        @endforeach
                    </x-approval.select>
                    @endif
                    <!--申報時數-->
                    <x-approval.input c="3" m="2" label="申報時數" field="details[idx].hours" Xname="`details[${idx}][hours]`" disabled="!isStart" type="number" min="0"/>
                    <!--備註-->  
                    <x-approval.input c="3" m="4" label="備註" field="details[idx].remark" Xname="`details[${idx}][remark]`" disabled="!isStart" />
                    @if ($isStart)
                    <x-approval.remove c="3" m="1" Xclick="removeDetail(idx, mainData.details)" />
                    @endif
                    <!--<x-approval.input c="3" m="30" field="details[idx].custom" Xname="`details[${idx}][custom]`" disabled class="border-0 pl-10 h-[20px]"/>-->
                </div>
            </template>
        </x-approval.detail>
    </div>
</x-approval-form>