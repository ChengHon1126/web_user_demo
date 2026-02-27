<x-approval-form :allData="$allData">
    <div class="grid grid-cols-12 md:grid-cols-4 gap-2">
        <input type="hidden" name="contract_no" :value="mainData.contract_no" :disabled="!isCreate" />
        <input type="hidden" name="area_no" :value="mainData.area_no" :disabled="!isCreate" />
        <input type="hidden" name="dept_id" :value="mainData.creator_dept" :disabled="!isCreate" />

        <input type="hidden" name="sale_order_id" :value="mainData.sale_order_id" :disabled="!isCreate" />
        <!--合約號-->
        @if (!$isStart)
            <x-approval.input c="6" m="1" field="so_no" label="合約號" readonly />
        @endif
        {{-- <x-approval.input c="6" m="1" field="contract_no" label="合約號" readonly disabled="!isStart" /> --}}
        <!--申請日期-->
        <x-approval.input c="6" m="1" field="created_at" label="申請日期" disabled="!isStart" />
        <!--申請部門-->
        <x-approval.input c="6" m="1" field="creator_dept_name" label="申請部門" disabled="!isStart" />
        <!--申請人-->
        <x-approval.input c="6" m="1" field="creator_name" label="申請人" disabled="!isStart" />


        <x-approval.input c="6" m="1" field="out_date" label="出庫日期" class="datepicker" disabled="!isStart" required />
        {{-- <x-approval.input c="6" m="1" field="total_amount" label="總價" readonly /> --}}
        <!--附件-->
        {{-- <x-approval.files c="12" m="4" field="attachments" label="附件" acceptedFileTypes="image/*,application/pdf"
            :condition="$isStart" :file="$allData['mainData']['attachments'] ?? []" /> --}}
    </div>

    <x-approval.body :text="'承攬廠商'" c="12" m="4" :border="true">
        <x-approval.input c="6" m="1" field="customer_name" label="客戶名稱" disabled />
        <x-approval.input c="6" m="1" field="customer_phone" label="客戶電話" disabled />

        <x-approval.input c="6" m="4" field="customer_address" label="客戶地址" disabled />
    </x-approval.body>
    <!--明細-->
    <x-approval.title text="銷售明細">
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
            {{-- <div class="flex justify-center items-center btn btn-sm cursor-pointer" @click="addDetail()">新增項目</div> --}}
        @endif
    </x-approval.title>

    <x-approval.detail>
        <template x-for="(item, idx) in detailItems" :key="idx">
            <div class="d-item grid grid-cols-3 md:grid-cols-20 gap-x-2 relative" :data-idx="idx">
                <input type="hidden" :name="`detail[${idx}][sale_orders_detail_id]`" :value="item.id"
                    :disabled="!isStart" />
                <input type="hidden" :name="`detail[${idx}][product_stock_id]`" :value="item.product_stock.id"
                    :disabled="!isStart" />
                <input type="hidden" :name="`detail[${idx}][product_id]`" :value="item.product_stock.product.id"
                    :disabled="!isStart" />
                <input type="hidden" :name="`detail[${idx}][warehouse_id]`"
                    :value="item.product_stock.location.warehouse_id" :disabled="!isStart" />
                <input type="hidden" :name="`detail[${idx}][location_id]`" :value="item.product_stock.location.id"
                    :disabled="!isStart" />
                <!-- 項次 -->
                <x-approval.no :c="3" :m="1" />

                <div class="col-span-3 md:col-span-4">
                    <label class="label">品名 <span class="text-red-500">*</span></label>
                    <input type="text"
                        :class="['input w-full', !isStart && 'cursor-default text-center px-0 input-gray3']"
                        :value="item.product_stock.product.name" readonly />
                </div>

                <!-- 倉位（動態，選產品後才出現） -->
                <div class="col-span-3 md:col-span-4">
                    <label class="label">倉位 <span class="text-red-500">*</span></label>
                    <input type="text"
                        :class="['input w-full', !isStart && 'cursor-default text-center px-0 input-gray3']"
                        :value="item.product_stock.location.warehouse.name + ' / ' + item.product_stock.location.name"
                        readonly />
                </div>
                <div class="col-span-1 md:col-span-3">
                    <label class="label">訂單數量</label>
                    <input type="text" class="input w-full cursor-default text-center px-0 input-gray3"
                        :value="isStart ? detailItems[idx].qty_ordered : detailItems[idx].sale_orders_detail.qty_ordered"
                        :name="`detail[${idx}][qty_ordered]`" readonly :disabled="!isStart" />
                </div>
                {{-- 預計入庫數量 改為可編輯 --}}
                <div class="col-span-1 md:col-span-3">
                    <label class="label">預計出庫數量</label>
                    <input type="number" step="1"
                        :class="['input w-full text-center ', !isStart && 'cursor-default px-0 input-gray3']"
                        @input="checkOutStockQty(idx)" x-model.number="detailItems[idx].qty_expected"
                        :name="`detail[${idx}][qty_expected]`" :max="detailItems[idx].qty_remaining"
                        :disabled="!isStart" @wheel.prevent />
                    <div class="mt-1 text-xs text-center text-gray-400" x-show="isStart">
                        剩餘可出庫：<span x-text="detailItems[idx].qty_remaining"></span>
                    </div>
                </div>
                <!-- 入庫數量 -->
                <div class="col-span-1 md:col-span-3">
                    <label class="label">實際出庫數量</label>
                    <div class="relative">
                        <input type="number" step="1"
                            :class="[
                                'input w-full text-center px-0',
                                {
                                    'border-green-500 bg-green-50': detailItems[idx].qty_actual >= detailItems[idx]
                                        .qty_expected,
                                    'border-red-400 bg-red-50': detailItems[idx].qty_actual < detailItems[idx]
                                        .qty_expected && detailItems[idx].qty_actual > 0,
                                },
                                !isStart && 'cursor-default input-gray3'
                            ]"
                            x-model.number="detailItems[idx].qty_actual" :value="detailItems[idx].qty_actual"
                            :name="`detail[${idx}][qty_actual]`" @input="checkOutStockQty(idx)" @wheel.prevent
                            :disabled="!isStart || !detailItems[idx].qty_expected || detailItems[idx].qty_expected == 0" />
                    </div>
                    <!-- 狀態標記 -->
                    <div class="mt-1 text-xs text-center">
                        <span
                            x-show="detailItems[idx].qty_actual >= detailItems[idx].qty_expected && detailItems[idx].qty_expected > 0"
                            class="text-green-600 font-semibold">✔ 已全數出庫</span>
                        <span
                            x-show="detailItems[idx].qty_actual > 0 && detailItems[idx].qty_actual < detailItems[idx].qty_expected"
                            class="text-yellow-500 font-semibold">⚠ 部分出庫</span>
                        <span x-show="!detailItems[idx].qty_actual || detailItems[idx].qty_actual == 0"
                            class="text-gray-400">尚未出庫</span>
                    </div>
                </div>
                <!-- 備註 -->
                <div class="col-span-3 md:col-span-20">
                    <label class="label">備註</label>
                    <textarea class="textarea w-full" :name="`detail[${idx}][remark]`" x-model="detailItems[idx].remark" rows="1"
                        :disabled="!isStart"></textarea>
                </div>

                <!-- 刪除按鈕 -->
                {{-- <div class="absolute top-2 right-2" x-show="isStart">
                    <button type="button" class="btn btn-xs btn-error" @click="removeDetail(idx)">✕</button>
                </div> --}}
            </div>
        </template>
    </x-approval.detail>
    <!--附件-->
    <x-approval.files field="attachments" text="附件" :condition="$isStart" :file="$allData['mainData']['attachments'] ?? []" />
</x-approval-form>
