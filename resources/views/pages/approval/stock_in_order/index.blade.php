<x-approval-form :allData="$allData">

    <div class="grid grid-cols-12 md:grid-cols-4 gap-2">
        {{-- <span x-show="isCreate">新增表單</span> --}}

        <input type="hidden" name="id" :value="mainData.po_id" :disabled="!isCreate" />
        <input type="hidden" name="area_no" :value="mainData.area_no" :disabled="!isCreate" />
        <input type="hidden" name="dept_id" :value="mainData.creator_dept" :disabled="!isCreate" />
        <!--合約號-->
        <x-approval.input c="6" m="1" field="po_no" label="採購單號" readonly disabled="!isStart" />
        @if (!$isStart)
            <!--入庫單號-->
            <x-approval.input c="6" m="1" field="si_no" label="入庫單號" readonly disabled />
        @endif
        <!--區域-->
        <x-approval.input c="6" m="1" field="area_name" label="區域" readonly disabled="!isStart" />
        <!--申請日期-->
        <x-approval.input c="6" m="1" field="created_date" label="申請日期" disabled />
        <!--申請部門-->
        <x-approval.input c="6" m="1" field="creator_dept_name" label="申請部門" disabled />
        <!--申請人-->
        <x-approval.input c="6" m="1" field="creator_name" label="申請人" disabled />

        <x-approval.input c="6" m="1" field="supplier_name" label="廠商名稱" disabled />

        <x-approval.input c="6" m="1" field="in_date" label="入庫日期" class="apply_date_picker" disabled="!isStart" />

        <!--附件-->
        {{-- <x-approval.files c="12" m="4" field="attachments" label="附件" acceptedFileTypes="image/*,application/pdf"
            :condition="$isStart" :file="$allData['mainData']['attachments'] ?? []" /> --}}
    </div>
    <div class="flex-6 grid grid-cols-12 md:grid-cols-12 gap-2">
        <x-approval.textarea c="12" m="12" field="remark" label="備註" disabled="!isStart" rows="2" resize />
    </div>
    {{-- <x-approval.body :text="'承攬廠商'" c="12" m="4" :border="true">
        <x-approval.select c="12" m="12" field="supplier_id" label="廠商名稱" disabled="!isStart" required isColumnUser>
            <option value="">請選擇</option>
            @foreach ($allData['options']['supplier'] as $val)
                <option value="{{ $val['id'] }}">{{ $val['name'] }}({{ $val['code'] }})</option>
            @endforeach
        </x-approval.select>
    </x-approval.body> --}}
    <!--明細-->
    <x-approval.title text="明細">
        @if ($isStart)
            <button type="button" class="btn btn-sm btn-primary gap-0" @click="copyRows()"
                x-show="selectedRows.length > 0">
                複製 (<span x-text="selectedRows.length"></span>)
            </button>
            <button type="button" class="btn btn-sm btn-error gap-0" style="display:none" @click="deleteSelectedRows()"
                x-show="selectedRows.length > 0">
                刪除選取列 (<span x-text="selectedRows.length"></span>)
            </button>
            {{-- <label class="checkbox-wrapper">
                <input type="checkbox" x-model="selectAll" @change="toggleSelectAll()" />
                <span class="text-sm">全選</span>
            </label> --}}
        @endif
    </x-approval.title>
    {{-- <div class="alert alert-info">
        $isStart = {{ $isStart ? 'true' : 'false' }} ({{ var_export($isStart, true) }})
    </div> --}}
    <x-approval.detail>
        <template x-for="(item, idx) in detailItems" :key="idx">
            <div class="z-0  border rounded-lg p-4 mb-4 bg-white transition-all duration-200"
                :class="item.selected ? 'border-blue-500 shadow-lg shadow-blue-200' : 'border-gray-300'">
                <div class="flex justify-between items-center mb-3">

                    <div class="flex items-center gap-2">
                        <h4 class="font-bold text-lg">項目 <span x-text="idx + 1"></span></h4>

                    </div>
                </div>
                <div class="d-item grid grid-cols-3 md:grid-cols-16 gap-2 relative" :data-idx="idx">

                    <!-- 隱藏欄位 -->
                    <input type="hidden" :name="`detail[${idx}][purchase_order_item_id]`"
                        :value="detailItems[idx].purchase_order_item_id" :disabled="!isStart" />
                    <input type="hidden" :name="`detail[${idx}][warehouse_id]`" :value="item.location.warehouse.id"
                        :disabled="!isStart" />
                    <input type="hidden" :name="`detail[${idx}][location_id]`" :disabled="!isStart"
                        :value="item.location.id" :disabled="!isStart" />
                    <!-- 品名 -->
                    <div class="col-span-1 md:col-span-3">
                        <label class="label">品名</label>
                        <input type="text" class="input w-full cursor-default text-center px-0 input-gray3"
                            :value="detailItems[idx].product.name" :name="`detail[${idx}][product_name]`" readonly
                            :disabled="!isStart" />
                        <input type="hidden" :value="detailItems[idx].product.id"
                            :name="`detail[${idx}][product_id]`" :disabled="!isStart" />
                    </div>

                    <!-- 倉庫 -->
                    <div class="col-span-3 md:col-span-4">
                        <label class="label">倉位 <span class="text-red-500">*</span></label>
                        <input type="text"
                            :class="['input w-full', !isStart && 'cursor-default text-center px-0 input-gray3']"
                            :value="item.location.warehouse.name + ' / ' + item.location.name" readonly />
                    </div>

                    <!-- 採購數量 -->
                    <div class="col-span-1 md:col-span-3">
                        <label class="label">採購數量</label>
                        <input type="text" class="input w-full cursor-default text-center px-0 input-gray3"
                            :value="isStart ? detailItems[idx].qty_ordered : detailItems[idx].purchase_order_detail.qty_ordered"
                            :name="`detail[${idx}][qty_ordered]`" readonly :disabled="!isStart" />
                    </div>
                    {{-- 預計入庫數量 改為可編輯 --}}
                    <div class="col-span-1 md:col-span-3">
                        <label class="label">預計入庫數量</label>
                        <input type="number" step="1" class="input w-full text-center px-0"
                            x-model.number="detailItems[idx].qty_expected" :name="`detail[${idx}][qty_expected]`"
                            :max="detailItems[idx].qty_remaining" :disabled="!isStart" @wheel.prevent />
                        <div class="mt-1 text-xs text-center text-gray-400">
                            剩餘可入庫：<span x-text="detailItems[idx].qty_remaining"></span>
                        </div>
                    </div>
                    <!-- 入庫數量 -->
                    <div class="col-span-1 md:col-span-3">
                        <label class="label">入庫數量</label>
                        <div class="relative">
                            <input type="number" step="1" class="input w-full text-center px-0"
                                :class="{
                                    'border-green-500 bg-green-50': detailItems[idx].qty_actual >= detailItems[idx]
                                        .qty_expected,
                                    'border-red-400 bg-red-50': detailItems[idx].qty_actual < detailItems[idx]
                                        .qty_expected && detailItems[idx].qty_actual > 0,
                                }"
                                x-model.number="detailItems[idx].qty_actual" :value="detailItems[idx].qty_actual"
                                :name="`detail[${idx}][qty_actual]`" @input="checkInStockQty(idx)"
                                :disabled="!isStart" @wheel.prevent />
                        </div>
                        <!-- 狀態標記 -->
                        <div class="mt-1 text-xs text-center">
                            <span x-show="detailItems[idx].qty_actual >= detailItems[idx].qty_expected"
                                class="text-green-600 font-semibold">✔ 已全數入庫</span>
                            <span
                                x-show="detailItems[idx].qty_actual > 0 && detailItems[idx].qty_actual < detailItems[idx].qty_expected"
                                class="text-yellow-500 font-semibold">⚠ 部分入庫</span>
                            <span x-show="!detailItems[idx].qty_actual || detailItems[idx].qty_actual == 0"
                                class="text-gray-400">尚未入庫</span>
                        </div>
                    </div>

                    <!-- 備註 -->
                    <div class="col-span-3 md:col-span-16">
                        <label class="label">備註</label>
                        <textarea class="textarea w-full" :class="isStart ? '' : 'input-gray3'" :name="`detail[${idx}][remark]`"
                            x-model="detailItems[idx].remark" rows="2" :disabled="!isStart"></textarea>
                    </div>

                </div>
            </div>
        </template>
    </x-approval.detail>
    <!--附件-->
    <x-approval.files field="attachments" text="附件" :condition="$isStart" :file="$allData['mainData']['attachments'] ?? []" />
</x-approval-form>
