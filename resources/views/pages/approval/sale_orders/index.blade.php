<x-approval-form :allData="$allData">
    <div class="grid grid-cols-12 md:grid-cols-4 gap-2">
        <input type="hidden" name="contract_no" :value="mainData.contract_no" :disabled="!isCreate" />
        <input type="hidden" name="area_no" :value="mainData.area_no" :disabled="!isCreate" />
        <input type="hidden" name="dept_id" :value="mainData.creator_dept" :disabled="!isCreate" />
        <!--合約號-->
        @if (!$isStart)
            <x-approval.input c="6" m="1" field="so_no" label="合約號" readonly />
        @endif
        {{-- <x-approval.input c="6" m="1" field="contract_no" label="合約號" readonly disabled="!isStart" /> --}}
        <!--申請日期-->
        <x-approval.input c="6" m="1" field="created_date" label="申請日期" disabled="!isStart" />
        <!--申請部門-->
        <x-approval.input c="6" m="1" field="creator_dept_name" label="申請部門" disabled="!isStart" />
        <!--申請人-->
        <x-approval.input c="6" m="1" field="creator_name" label="申請人" disabled="!isStart" />


        <x-approval.input c="6" m="1" field="order_date" label="銷售日期" class="datepicker" disabled="!isStart"
            required />
        <x-approval.input c="6" m="1" field="total_amount" label="總價" readonly />
        <!--附件-->
        {{-- <x-approval.files c="12" m="4" field="attachments" label="附件" acceptedFileTypes="image/*,application/pdf"
            :condition="$isStart" :file="$allData['mainData']['attachments'] ?? []" /> --}}
    </div>

    <x-approval.body :text="'承攬廠商'" c="12" m="4" :border="true">
        <x-approval.input c="6" m="1" field="customer_name" label="客戶名稱" disabled="!isStart" />
        <x-approval.input c="6" m="1" field="customer_phone" label="客戶電話" disabled="!isStart" />

        <x-approval.input c="6" m="4" field="customer_address" label="客戶地址" disabled="!isStart" />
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
            <div class="flex justify-center items-center btn btn-sm cursor-pointer" @click="addDetail()">新增項目</div>
        @endif
    </x-approval.title>

    <x-approval.detail>
        <template x-for="(item, idx) in detailItems" :key="idx">
            <div class="d-item grid grid-cols-3 md:grid-cols-20 gap-x-2 relative" :data-idx="idx">

                <!-- 項次 -->
                <x-approval.no :c="3" :m="1" />

                <div class="col-span-3 md:col-span-4">
                    <label class="label">品名 <span class="text-red-500">*</span></label>
                    @if ($isStart)
                        <select :name="`detail[${idx}][product_id]`" class="tomselect"
                            @change="onProductSelect(idx, $event)" :disabled="!isStart">
                            <option value="">請選擇產品</option>
                            @foreach ($allData['options']['products'] as $p)
                                <option value="{{ $p['id'] }}" data-price="{{ $p['price'] }}"
                                    data-name="{{ $p['name'] }}">
                                    {{ $p['name'] }}（{{ $p['code'] }}）
                                </option>
                            @endforeach
                        </select>
                    @else
                        {{-- <x-approval.input c="6" m="1" field=`item.product_stock.product.name` readonly /> --}}
                        <input type="text" class="input w-full cursor-default text-center px-0 input-gray3"
                            :value="item.product_stock.product.name" readonly />
                    @endif
                </div>

                <!-- 倉位（動態，選產品後才出現） -->
                <div class="col-span-3 md:col-span-4">
                    <label class="label">倉位 <span class="text-red-500">*</span></label>
                    @if ($isStart)
                        <select :name="`detail[${idx}][stock_id]`" class="tomselect location-select"
                            @change="onLocationSelect(idx, $event)" :disabled="!isStart || !item.product_id">
                            <option value="">請先選產品</option>
                            <template x-for="loc in item.locations" :key="loc.stock_id">
                                <option :value="loc.stock_id" :data-qty="loc.qty_available"
                                    :data-location-id="loc.location_id" :data-warehouse-id="loc.warehouse_id"
                                    x-text="`${loc.warehouse_name} / ${loc.location_name}（庫存：${loc.qty_available}）`">
                                </option>
                            </template>
                        </select>
                    @else
                        <input type="text" class="input w-full cursor-default text-center px-0 input-gray3"
                            :value="item.product_stock.warehouse.name + ' / ' + item.product_stock.location.name"
                            readonly />
                    @endif
                </div>

                <!-- 可用庫存（唯讀提示） -->
                <div class="col-span-1 md:col-span-2">
                    <label class="label">可用庫存</label>
                    <input type="number" class="input w-full input-gray3 text-center"
                        :value="isStart ? item.qty_available ?? '-' : item.product_stock.qty" readonly />
                </div>

                <!-- 銷售數量 -->
                <div class="col-span-1 md:col-span-2">
                    <label class="label">數量 <span class="text-red-500">*</span></label>
                    <input type="number" min="1" :max="item.qty_available" class="input w-full text-center"
                        :class="[
                            'input w-full text-center px-0',
                            { 'border-red-400': item.qty_ordered > item.qty_available },
                            !isStart && 'cursor-default input-gray3'
                        ]"
                        :name="`detail[${idx}][qty_ordered]`" x-model.number="detailItems[idx].qty_ordered"
                        @input="countPrice(idx)" :disabled="!isStart" @wheel.prevent />
                    <p x-show="item.qty_ordered > item.qty_available" class="text-red-500 text-xs mt-1">超過庫存數量</p>
                </div>

                <!-- 售價 -->
                <div class="col-span-1 md:col-span-2">
                    <label class="label">售(單)價</label>
                    <input type="number" min="0"
                        class="input w-full cursor-default text-center px-0 input-gray3"
                        :name="`detail[${idx}][unit_price]`" x-model.number="detailItems[idx].price"
                        @input="countPrice(idx)" readonly />
                </div>

                <!-- 小計 -->
                <div class="col-span-1 md:col-span-2">
                    <label class="label">小計</label>
                    <input type="text" class="input w-full input-gray3 text-center"
                        :name="`detail[${idx}][subtotal]`" :value="item.subtotal" readonly />
                </div>

                <!-- 備註 -->
                <div class="col-span-3 md:col-span-20">
                    <label class="label">備註</label>
                    <textarea class="textarea w-full" :name="`detail[${idx}][remark]`" x-model="detailItems[idx].remark" rows="1"
                        :disabled="!isStart"></textarea>
                </div>

                <!-- 刪除按鈕 -->
                <div class="absolute top-2 right-2" x-show="isStart">
                    <button type="button" class="btn btn-xs btn-error" @click="removeDetail(idx)">✕</button>
                </div>
            </div>
        </template>
    </x-approval.detail>
    <!--附件-->
    <x-approval.files field="attachments" text="附件" :condition="$isStart" :file="$allData['mainData']['attachments'] ?? []" />
</x-approval-form>
