<x-approval-form :allData="$allData">
    <div class="grid grid-cols-12 md:grid-cols-4 gap-2">
        <input type="hidden" name="contract_no" :value="mainData.contract_no" :disabled="!isCreate" />
        <input type="hidden" name="area_no" :value="mainData.area_no" :disabled="!isCreate" />
        <input type="hidden" name="dept_id" :value="mainData.creator_dept" :disabled="!isCreate" />
        <!--申請日期-->
        <x-approval.input c="6" m="1" field="created_date" label="申請日期" readonly />

        <x-approval.input c="6" m="1" field="area_name" label="地區" readonly disabled="!isStart" />
        <!--申請部門-->
        <x-approval.input c="6" m="1" field="creator_dept_name" label="申請部門" disabled />
        <!--申請人-->
        <x-approval.input c="6" m="1" field="creator_name" label="申請人" disabled />
        <x-approval.input c="6" m="1" field="order_date" label="採購日期" class="datepicker" disabled="!isStart" />
        <x-approval.input c="6" m="1" field="expected_date" label="預計到貨日期" class="datepicker" disabled="!isStart"
            required />
    </div>
    <div class="grid grid-cols-12 md:grid-cols-4 gap-2">
        <x-approval.input c="6" m="1" field="total_amount" label="總計" readonly />
    </div>
    <x-approval.body :text="'承攬廠商'" c="12" m="4" :border="true">
        <x-approval.select c="12" m="12" field="supplier_id" label="廠商名稱" disabled="!isStart" required isColumnUser>
            <option value="">請選擇</option>
            @foreach ($allData['options']['supplier'] as $val)
                <option value="{{ $val['id'] }}">{{ $val['name'] }}({{ $val['code'] }})</option>
            @endforeach
        </x-approval.select>
    </x-approval.body>
    <!--明細-->
    <x-approval.title text="採購明細項目">
        @if ($isStart)
            <button type="button" class="btn btn-sm btn-primary gap-0" @click="copyRows()"
                x-show="selectedRows.length > 0">
                複製 (<span x-text="selectedRows.length"></span>)
            </button>
            <button type="button" class="btn btn-sm btn-error gap-0" style="display:none" @click="deleteSelectedRows()"
                x-show="selectedRows.length > 0">
                刪除選取列 (<span x-text="selectedRows.length"></span>)
            </button>
            <label class="checkbox-wrapper">
                <input type="checkbox" x-model="selectAll" @change="toggleSelectAll()" />
                <span class="text-sm">全選</span>
            </label>
            <div class="flex justify-center items-center btn btn-sm cursor-pointer" @click="addDetail()">新增項目</div>
        @endif
    </x-approval.title>
    <x-approval.detail>
        <template x-for="(item, idx) in detailItems" :key="idx">
            <div class="d-item grid grid-cols-3 md:grid-cols-20 gap-x-2 relative" :data-idx="idx">
                <!--項次-->
                <x-approval.no :c="3" :m="1" />
                <!--作番號-->
                <!--產品名稱-->
                <div class="col-span-2 md:col-span-4">
                    <label class="label">產品名稱</label>
                    <div>
                        @if ($isStart)
                            <select class="tomselect product-select" :name="`detail[${idx}][code]`"
                                :data-idx="idx" @change="onProductSelect(idx, $event)">
                                <option value="">請輸入搜尋...</option>
                                <template x-for="product in options.product" :key="product.id">
                                    <option :value="product.id" :selected="item.product_id == product.id"
                                        :data-price="product.price" :data-product-name="product.name"
                                        x-text="`${product.name} (${product.code || 'N/A'})`">
                                    </option>
                                </template>
                            </select>
                        @else
                            <input class="input input-gray3 flex-1" :value="item.product.name" disabled />
                        @endif
                    </div>
                </div>

                <!--倉位名稱-->
                <div class="col-span-1 md:col-span-3">
                    <label class="label">儲位名稱</label>
                    @if ($isStart)
                        <select class="tomselect location-select" :name="`detail[${idx}][location_id]`">
                            <option value="">請輸入搜尋...</option>
                            <template x-for="location in options.location" :key="location.id">
                                <option :value="location.id" :selected="item.location_id == location.id"
                                    x-text="location.name">
                                </option>
                            </template>
                        </select>
                    @else
                        <input class="input input-gray3 flex-1" :value="item.location.name" disabled />
                    @endif
                </div>

                <!--採購數量-->
                <div class="col-span-1 md:col-span-3">
                    <label class="label">採購數量</label>
                    <input type="number"
                        :class="['input w-full', !isStart && 'cursor-default text-center px-0 input-gray3']"
                        :value="detailItems[idx].qty_ordered" :name="`detail[${idx}][qty_ordered]`"
                        x-model="detailItems[idx].qty_ordered" @input="countPrice(idx)" :disabled="!isStart" />
                </div>

                <!--單價-->
                <div class="col-span-1 md:col-span-3">
                    <label class="label">單價</label>
                    <input type="number" step="0.01"
                        :class="['input w-full', !isStart && 'cursor-default text-center px-0 input-gray3']"
                        :value="detailItems[idx].price" :name="`detail[${idx}][price]`" @input="countPrice(idx)"
                        :disabled="!isStart" />
                </div>

                <!--小計-->
                <div class="col-span-1 md:col-span-3">
                    <label class="label">小計</label>
                    <input type="number" step="0.01"
                        class="input w-full cursor-default text-center px-0 input-gray3"
                        :value="detailItems[idx].subtotal" :name="`detail[${idx}][subtotal]`" readonly />
                </div>
            </div>
        </template>
    </x-approval.detail>
    <!--附件-->
    <x-approval.files field="attachments" text="附件" :condition="$isStart" :file="$allData['mainData']['attachments'] ?? []" />
</x-approval-form>
