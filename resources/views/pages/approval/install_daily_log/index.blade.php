<x-approval-form :allData="$allData" width="1000px">
    <div class="grid grid-cols-12 md:grid-cols-11 gap-2"> 
        <input type="hidden" name="area_no" :value="mainData.creator_area_no" :disabled="!isCreate" />
        <!--作業者-->
        <x-approval.input c="5" m="2" field="creator_name" label="{{ __('approval.作業者') }}" disabled />
        <!--部門-->
        <x-approval.input c="4" m="3" field="creator_dept_name" label="{{ __('approval.部門') }}" disabled />
        <!--地區-->
        <x-approval.input c="3" m="2" field="creator_area_name" label="{{ __('approval.地區') }}" disabled />
        <!--填寫日期-->
        <x-approval.input c="6" m="2" field="created_date" label="{{ __('approval.填寫日期') }}" disabled />
        <!--申報日期-->
        <x-approval.input c="6" m="2" field="apply_date" label="{{ __('install_daily_log.申報日期') }}" class="apply_date_picker" disabled="!isStart" placeholder="" />
    </div>
    <x-approval.body :text="'自主檢查'" c="2" m="2" :border="true">
        <!--自主檢查-->
        <div class="col-span-2">
            <div class="flex items-center flex-wrap gap-x-4 gap-y-2 py-1">
                <label class="checkbox-wrapper flex-wrap" @disabled(!$isCreate)>
                    <input type="checkbox" name="confirmed1" 
                        x-model="mainData.confirmed1" 
                        :disabled="!isCreate" />
                    <span class="text-sm">{{ __('install_daily_log.安全帶掛勾-正確') }}</span>
                </label>
                <label class="checkbox-wrapper flex-wrap" @disabled(!$isCreate)>
                    <input type="checkbox" name="confirmed2" 
                        x-model="mainData.confirmed2" 
                        :disabled="!isCreate" />
                    <span class="text-sm">{{ __('install_daily_log.安全帽配戴-正確') }}</span>
                </label>
                <label class="checkbox-wrapper flex-wrap" @disabled(!$isCreate)>
                    <input type="checkbox" name="confirmed3" 
                        x-model="mainData.confirmed3" 
                        :disabled="!isCreate" />
                    <span class="text-sm">{{ __('install_daily_log.電源開關-正確') }}</span>
                </label>
            </div>
        </div>
    </x-approval.body>
    <x-approval.title text="{{ __('install_daily_log.日誌明細') }}">
        @if($isStart)
            <div class="flex justify-center items-center btn btn-sm cursor-pointer" @click="addDetail()">新增項目</div>
        @endif
    </x-approval.title>
    <x-approval.detail>
        <template x-for="(item, idx) in detailItems" :key="idx">
            <div class="d-item grid grid-cols-20 md:grid-cols-70 gap-x-2 relative" :data-idx="idx">                
                <!--項次-->
                <x-approval.no :c="20" :m="2" />
                <!--類別-->
                <x-approval.select c="10" m="6" alpine="detailItems[idx]" field="work_type" Xname="`detail[${idx}][work_type]`" label="{{ __('install_daily_log.類別') }}" xChange="changeType(idx)" disabled="!isStart" class="text-center justify-center !px-0">
                    <option value="1">{{ __('install_daily_log.安裝') }}</option>
                    <option value="2">{{ __('install_daily_log.試車') }}</option>
                </x-approval.select>
                <!--作番號-->
                <div class="col-span-10 md:col-span-9">
                    <label class="label">{{ __('install_daily_log.作番號') }}</label>
                    @if ($isStart)
                        <input type="hidden" :name="`detail[${idx}][wip_id]`"
                            x-model="detailItems[idx].wip_id" />
                        <select class="facilityno" :name="`detail[${idx}][facility_no]`"
                            x-model="detailItems[idx].facility_no" placeholder="搜尋作番號">
                            <option value=""></option>
                        </select>
                    @else
                        <input type="text" class="input w-full input-gray3"
                            :value="detailItems[idx].facility_no" disabled />
                    @endif
                </div>
                <!--標準工時-->
                <div class="col-span-10 md:col-span-5">
                    <label class="label">{{ __('install_daily_log.標準工時') }}</label>
                    @if ($isStart)
                        <div class="input w-full input-gray3"
                            x-html="detailItems[idx].standard_hours_display"></div>
                        <input type="hidden" :name="`detail[${idx}][standard_hours]`"
                            x-model="detailItems[idx].standard_hours" />
                    @else
                        <input type="text" class="input w-full input-gray3"
                            :value="detailItems[idx].standard_hours" disabled />
                    @endif
                </div>
                <!--作番累計總工時-->
                <div class="col-span-10 md:col-span-8">
                    <label class="label">作番累計總工時</label>
                    <div class="input w-full input-gray3"
                        x-html="detailItems[idx].total_hours_display ?? '-' "></div>
                </div>
                <!--階段-->
                <x-approval.select c="20" m="19" alpine="detailItems[idx]" field="stage" Xname="`detail[${idx}][stage]`" label="{{ __('install_daily_log.階段') }}" disabled="!isStart">
                    <option value="">請選擇</option>
                    <template x-for="option in getStageOptions(idx)" :key="option.value">
                        <option :value="option.value" :selected="detailItems[idx].stage === option.value" x-text="option.label"></option>
                    </template>
                </x-approval.select>
                <!--階段工時-->
                <div class="col-span-10 md:col-span-6">
                    <label class="label">階段工時</label>
                    <div class="input w-full input-gray3">-</div>
                </div>
                <!--今日工時-->
                <div class="col-span-10 md:col-span-7">
                    <label class="label">{{ __('install_daily_log.工時') }}</label>
                    <input type="number" :name="`detail[${idx}][hours]`"
                        class="input w-full" min="1" max="20"
                        :class="isCreate ? '' : 'input-gray3'"
                        step="1" inputmode="numeric" placeholder="必填"
                        x-model="detailItems[idx].hours" @change="limit(idx)"
                        @disabled(!$isCreate) />
                </div>
                <!--是否完成-->
                <div class="col-span-10 md:col-span-6">
                    <label class="label">{{ __('install_daily_log.完成') }}</label>
                    <div class="ck-group">
                        <label class="checkbox-wrapper" @disabled(!$isCreate)>
                            <input type="checkbox" :name="`detail[${idx}][is_completed]`"
                                value="1" x-model="detailItems[idx].is_completed"
                                @disabled(!$isCreate) />
                            <span class="text-sm">{{ __('install_daily_log.已完成') }}</span>
                        </label>
                    </div>
                </div>
                @if ($isStart)
                <x-approval.remove :c="10" :m="2" />
                @endif
                <!--規格-->
                <div class="col-span-20 md:col-span-65 flex pl-8"
                    x-show="detailItems[idx].spec">規格：<span
                    x-html="detailItems[idx].spec"></span></div>
            </div>
        </template>
    </x-approval.detail>                      
</x-approval-form>
<script>    
    window.i18n = @json(__('install_daily_log'));
</script>