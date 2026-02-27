<x-approval-form :allData="$allData" width="1200px">
    @php
        extract($allData);
        $isStart = $allData['isStart'] ?? false;
        $canEdit = $isStart; // 起草可修改
        // ddd($allData['mainData']);
        // dd($allData);
    @endphp
    <input type="hidden" name="id" :value="mainData.faultNotificationOvertimeLog.id" :disabled="!isCreate" />

    <x-approval.body :text="'加班明細'" c="12" m="12" :border="true">

        <!-- 加班時數說明（可點擊展開） -->
        <div class="col-span-12 md:col-span-12" x-data="{ open: false }">
            <button type="button" class="text-blue-600 text-sm flex items-center gap-1 hover:underline"
                @click="open = !open">
                <i class="fa-solid fa-circle-info"></i>
                <span x-text="open ? '隱藏加班時數計算說明' : '查看加班時數計算說明'"></span>
            </button>

            <div x-show="open" x-transition
                class="mt-3 p-4 bg-gray-50 border border-gray-200 rounded-lg text-sm leading-relaxed">

                <p class="font-semibold mb-2">加班時數自動扣除休息時間</p>

                <p class="mb-2">
                    依勞基法規定，每連續工作四小時須扣除至少
                    <span class="font-semibold text-red-600">0.5 小時</span>
                    之休息時間，系統將自動依此原則調整加班時數。
                </p>

                <ul class="list-disc pl-5 mb-2">
                    <li>4 &lt; x ≤ 8 ：扣 0.5 小時</li>
                    <li>8 &lt; x ≤ 12：扣 1 小時</li>
                </ul>

                <p class="mt-2">
                    🔸 <span class="font-semibold">舉例說明：</span><br>
                    休息日出勤時間為 08:30 至 14:00，實際出勤 5.5 小時，
                    系統將自動扣除 0.5 小時休息時間，
                    <span class="font-semibold">最終認列加班時數為 5 小時</span>。
                </p>
            </div>
        </div>

        <div class="col-span-12 md:col-span-12" x-data="{ overtime_compensation_type: '{{ old('overtime_compensation_type', $mainData['faultNotificationOvertimeLog']['overtime_compensation_type'] ?? 'pay') }}' }">
            <div class="col-span-6 md:col-span-6 flex space-x-4">
                {{-- 加班費 --}}
                <label class="flex-1">
                    <input type="radio" name="overtime_compensation_type" value="pay" required
                        x-model="overtime_compensation_type" {{ !$isStart ? 'readonly' : '' }} {{ !$isStart ? 'disabled' : '' }} class="peer sr-only">
                    <div
                        class="w-full py-2 text-center rounded-lg border bg-blue-100
                                border-gray-300 transition-colors duration-200
                                cursor-pointer
                                peer-checked:bg-blue-500 peer-checked:text-white
                                {{ !$canEdit ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'hover:bg-blue-100' }}">
                        加班費
                    </div>
                </label>

                {{-- 補休 --}}
                <label class="flex-1">
                    <input type="radio" name="overtime_compensation_type" value="compensatory" required
                        x-model="overtime_compensation_type" {{ !$isStart ? 'readonly' : '' }}  {{ !$isStart ? 'disabled' : '' }} class="peer sr-only">
                    <div
                        class="w-full py-2 text-center rounded-lg border bg-green-100
                                border-gray-300 transition-colors duration-200
                                cursor-pointer
                                peer-checked:bg-green-500 peer-checked:text-white
                                {{ !$isStart ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'hover:bg-green-100' }}">
                        補休
                    </div>
                </label>
            </div>
        </div>
        <!-- 作番號 -->
        <x-approval.input c="6" m="2" field="facilityno" label="作番號" :disabled="!$isStart" placeholder="必填"
            :readonly="true" />

        <!-- 加班時間表單 -->
        <div class="col-span-12 md:col-span-12 grid grid-cols-12 gap-4" x-data="form()">


            <!-- 系統加班開始時間 -->
            <div class="col-span-12 md:col-span-4">
                <x-approval.input field="overtime_start" label="系統加班開始時間" type="text" x-model="startTime" readonly
                    disabled />
            </div>

            <!-- 系統加班結束時間 -->
            <div class="col-span-12 md:col-span-4">
                <x-approval.input field="overtime_end" label="系統加班結束時間" type="text" x-model="endTime" readonly
                    disabled />
            </div>
            <div class="col-span-12 md:col-span-4">
            </div>

            <!-- 手動加班開始時間 -->
            <div class="col-span-12 md:col-span-4">
                <x-approval.input field="manual_overtime_start" label="加班開始時間" type="text" x-model="manualStart"
                    :class="'datepicker-datetime'" :disabled="!$isStart" />
            </div>

            <!-- 手動加班結束時間 -->
            <div class="col-span-12 md:col-span-4">
                <x-approval.input field="manual_overtime_end" label="加班結束時間" type="text" x-model="manualEnd"
                    :class="'datepicker-datetime'" :disabled="!$isStart" />
            </div>

            <!-- 加班時數 -->
            <div class="col-span-12 md:col-span-4">
                <x-approval.input field="overtime_hours" label="加班時數" :readonly="true" x-model="overtimeHours"
                    placeholder="自動計算" x-bind:value="overtimeHours" />
            </div>
            <!-- 加班申請原因 -->
            <div class="col-span-12 md:col-span-12 flex gap-4">
                <div class="flex-3">
                    <x-approval.textarea c="12" m="14" field="overtime_reason" label="加班申請原因" :readonly="!$isStart"
                        rows="7" />
                </div>
            </div>

            <!-- 定位到達開始時間 -->
            <div class="col-span-12 md:col-span-4">
                <x-approval.input field="arrive_time" label="定位到達開始時間" type="datetime-local" x-model="arriveTime"
                    :readonly="true" />
            </div>

            <!-- 定位離開結束時間 -->
            <div class="col-span-12 md:col-span-4">
                <x-approval.input field="leave_time" label="定位離開結束時間" type="datetime-local" x-model="arriveEndTime"
                    :readonly="true" />
            </div>


        </div>
    </x-approval.body>



    {{-- 附件 --}}
    <x-approval.title text="附件" />
    <div>
        @if ($isStart)
            <!--附件上傳-->
            <div>
                <input type="file" class="filepond" name="attachments[]" data-filepond-required="true" multiple
                    data-max-files="10" data-max-file-size="10MB" data-files='@json($allData['mainData']['attachments'] ?? [])'>
            </div>
        @else
            <!--現有附件列表-->
            <div x-show="mainData.attachments && mainData.attachments.length > 0">
                <!-- <label class="label">已上傳的附件 (<span x-text="mainData.attachments.length"></span>)</label> -->
                <div class="flex flex-col gap-2">
                    <template x-for="(attachment, idx) in mainData.attachments" :key="idx">
                        <a :href="attachment.url" target="_blank"
                            class="flex items-center gap-3 p-3 border border-gray-300 rounded-lg hover:bg-gray-50 hover:border-blue-400 transition-all group">
                            {{-- 檔案圖示 --}}
                            <div
                                class="flex-shrink-0 w-10 h-10 flex items-center justify-center bg-blue-100 rounded-lg group-hover:bg-blue-200">
                                <!-- <i class="fa-solid fa-file text-blue-600 text-xl"></i> -->
                                <i class="mime-icon" :class="attachment.type"></i>
                            </div>

                            {{-- 檔案資訊 --}}
                            <div class="flex-1 min-w-0">
                                <div class="font-medium text-gray-900 md:truncate" x-text="attachment.name"></div>
                                <div class="text-sm text-gray-500 ft13" x-text="attachment.size_formatted"></div>
                            </div>

                            {{-- 下載圖示 --}}
                            <div class="flex-shrink-0">
                                <i class="fa-solid fa-download text-gray-400 group-hover:text-blue-600"></i>
                            </div>
                        </a>
                    </template>
                </div>
            </div>
        @endif
    </div>


</x-approval-form>
