<x-approval-form :allData="$allData" width="1200px">
    <!--表頭-->
    <div class="z-0 grid grid-cols-12 md:grid-cols-24 gap-2 main-form-card">
        <!-- 請購單號 -->
        <x-approval.input c="12" m="24" field="id" label="請購單號" disabled />
        <!--合約編號-->
        <div class="col-span-6 md:col-span-6">
            <label class="label">合約編號 </label>
            @if ($isStart)
                <select class="tomselect" name="contractno" x-ref="contractno">
                    <option value="">請輸入搜尋...</option>
                </select>
            @else
                <input class="input input-gray3" :value="mainData.contractno" disabled />
            @endif
        </div>

        <!--公司名稱-->
        <div class="col-span-6 md:col-span-6">
            <label class="label">公司名稱</label>
            @if ($isStart)
                <select class="tomselect" name="company_name" x-ref="company_name">
                    <option value="">請輸入搜尋...</option>
                </select>
            @else
                <input class="input input-gray3" :value="mainData.company_name" disabled />
            @endif
        </div>
        <!--電梯編號-->
        <div class="col-span-6 md:col-span-12 ">
            <label class="block label">電梯編號</label>
            @if ($isStart)
                <select class="tomselect  " name="elevator_id[]" x-ref="elevator_id" multiple>
                    <option value="">請輸入搜尋...</option>
                </select>
            @else
                <input class="input input-gray3 w-full"
                    :value="Array.isArray(mainData.elevator_id) ? mainData.elevator_id.join(', ') : mainData.elevator_id"
                    disabled />
            @endif
        </div>

        <!--申請人-->
        <x-approval.input c="6" m="6" field="creator" label="申請人" :disabled="true" />

        <!--採購類型-->
        <div class="col-span-6 md:col-span-6">
            <label class="label">採購類型 <span class="red">*</span></label>
            @if ($isStart)
                <select name="is_neworold" class="select w-full" x-model="mainData.is_neworold">
                    <option value="0">M社(台灣)</option>
                    <option value="2">P社(上海)</option>
                    <option value="3">庶務</option>
                </select>
            @else
                <input class="input input-gray3" :value="mainData.is_neworold_label" disabled />
            @endif
        </div>



        <!--請購原因-->
        <div class="col-span-6 md:col-span-12">
            <label class="label">請購原因 <span class="red">*</span></label>
            <input name="reason_for_purchase" class="input w-full" :class="isStart ? '' : 'input-gray3'"
                :placeholder="isStart ? '必填' : ''" x-model="mainData.reason_for_purchase" :readonly="!isStart"
                :disabled="!isStart" />
        </div>

        <!-- P社(上海)專用欄位 -->
        <template x-if="mainData.is_neworold == 2">
            <div class="col-span-12 md:col-span-24 grid grid-cols-12 md:grid-cols-24 gap-2 p-4 bg-blue-50 rounded-lg">
                <div class="col-span-12 md:col-span-24 mb-2">
                    <h3 class="font-bold text-blue-700"><i class="fas fa-info-circle"></i> P社(上海)專用資訊</h3>
                </div>

                <!--品保判定-->
                <div class="col-span-12 md:col-span-12">
                    <label class="label">品保判定 <span class="red">*</span></label>
                    @if ($isStart)
                        <select name="qc_determination" class="select w-full" x-model="mainData.qc_determination">
                            <option value="">請選擇</option>
                            <option value="SQ">SQ</option>
                            <option value="SR">SR</option>
                            <option value="待判定">待判定</option>
                            <option value="備品">備品</option>
                        </select>
                    @else
                        <input class="input input-gray3" :value="mainData.qc_determination || ''" disabled />
                    @endif
                </div>



                <!--是否急件-->
                <div class="col-span-12 md:col-span-12">
                    <label class="label">是否急件</label>

                    @if ($isStart)
                        <div class="form-control">
                            <label class="cursor-pointer label">

                                <input type="checkbox" name="is_urgent" class="checkbox checkbox-primary"
                                    x-model="mainData.is_urgent" value="1" />
                            </label>
                        </div>
                    @else
                        <input class="input input-gray3" :value="mainData.is_urgent ? '是' : '否'" disabled />
                    @endif
                </div>

                <!--急件原因-->
                <div class="col-span-12 md:col-span-12" x-show="mainData.is_urgent">
                    <label class="label">急件原因 <span class="red"
                            x-show="isStart && mainData.is_urgent">*</span></label>
                    @if ($isStart)
                        <textarea name="urgent_reason" class="textarea textarea-bordered w-full" rows="3"
                            :placeholder="mainData.is_urgent ? '請填寫原因，以判斷適合之運送方式' : ''" x-model="mainData.urgent_reason"></textarea>
                    @else
                        <textarea class="textarea textarea-bordered w-full input-gray3" rows="3" :value="mainData.urgent_reason || ''"
                            disabled></textarea>
                    @endif
                    <!--  -->
                    <p class="text-red">*若原因不充足或未填寫，將以普通案件方式處理。</p>
                    <p class="">*因上海採購作業時程較長，僅能盡力協調安排，恕無法保證於指定時間內送達。</p>
                </div>

                <!--急件證明附件-->
                <div class="col-span-12 md:col-span-12" x-show="mainData.is_urgent">
                    <label class="label">急件證明附件<span class="red"
                            x-show="isStart && mainData.is_urgent">*</span></label>
                    @if ($isStart)
                        <!--附件上傳（既有附件 id 需一併送出，否則後端刪除重建後會遺失）-->
                        <div>
                            <template x-for="(att, ai) in (mainData.urgent_attachments || [])" :key="'urgent-att-' + ai">
                                <input type="hidden" name="urgent_attachments[]" :value="att.id" />
                            </template>
                            <input type="file" class="filepond urgent-attachments-filepond"
                                name="urgent_attachments[]" multiple data-max-files="10" data-max-file-size="10MB"
                                :data-files='JSON.stringify(mainData.urgent_attachments || [])'>
                        </div>
                    @else
                        <!--現有附件列表-->
                        <div>
                            <template x-if="mainData.urgent_attachments && mainData.urgent_attachments.length > 0">
                                <div class="flex flex-col gap-2">
                                    <template x-for="(attachment, idx) in mainData.urgent_attachments"
                                        :key="idx">
                                        <a :href="attachment.url" target="_blank"
                                            class="flex items-center gap-3 p-3 border border-gray-300 rounded-lg hover:bg-gray-50 hover:border-blue-400 transition-all group">
                                            {{-- 檔案圖示 --}}
                                            <div
                                                class="flex-shrink-0 w-10 h-10 flex items-center justify-center bg-blue-100 rounded-lg group-hover:bg-blue-200">
                                                <i class="mime-icon" :class="attachment.type"></i>
                                            </div>
                                            {{-- 檔案資訊 --}}
                                            <div class="flex-1 min-w-0">
                                                <div class="font-medium text-gray-900 md:truncate"
                                                    x-text="attachment.name"></div>
                                                <div class="text-sm text-gray-500 ft13"
                                                    x-text="attachment.size_formatted"></div>
                                            </div>
                                            {{-- 下載圖示 --}}
                                            <div class="flex-shrink-0">
                                                <i
                                                    class="fa-solid fa-download text-gray-400 group-hover:text-blue-600"></i>
                                            </div>
                                        </a>
                                    </template>
                                </div>
                            </template>
                            <template x-if="!mainData.urgent_attachments || mainData.urgent_attachments.length === 0">
                                <div class="border border-gray-300 rounded-lg text-gray-400 text-center py-4">無檔案</div>
                            </template>
                        </div>
                    @endif
                </div>
                <!--XN作番號 (P社專用, canViewSupplier可檢視, canEditSupplier可編輯)-->
                <!-- @if (isset($allData['canViewSupplier']) && $allData['canViewSupplier']) -->
                <template x-if="mainData.is_neworold == 2">
                    <div class="col-span-12 md:col-span-12">
                        <label class="label">XN作番號 <span class="red">*</span></label>
                        @if (isset($allData['canEditSupplier']) && $allData['canEditSupplier'])
                            {{-- 採購人員可編輯 --}}
                            <input type="text" name="misc_facilityno" class="input w-full"
                                x-model="mainData.misc_facilityno" />
                        @else
                            {{-- 其他有檢視權限的人只能看 --}}
                            <input class="input input-gray3" :value="mainData.misc_facilityno || ''" disabled />
                        @endif
                    </div>
                </template>
                <!-- @endif -->
            </div>
        </template>
    </div>



    <x-approval.detail>
        <!--明細項目-->
        <x-approval.title text="請購明細項目">
        </x-approval.title>

        <template x-for="(item, idx) in detailItems" :key="item._index || idx">
            <div class="z-0  border rounded-lg p-4 mb-4 bg-white transition-all duration-200"
                :class="item.selected ? 'border-blue-500 shadow-lg shadow-blue-200' : 'border-gray-300'">
                <!-- 提交 id 和 item_code（用於採購人員階段更新） -->
                <template x-if="item.id">
                    <input type="hidden" :name="`detail[${idx}][id]`" :value="item.id" />
                </template>
                <template x-if="item.item_code">
                    <input type="hidden" :name="`detail[${idx}][item_code]`" :value="item.item_code" />
                </template>
                <div class="flex justify-between items-center mb-3">

                    <div class="flex items-center gap-2">
                        <h4 class="font-bold text-lg">項目 <span x-text="idx + 1"></span></h4>
                        <!-- 採購人員專用:檢視「部品主檔」按鈕、「自動推薦」按鈕 -->
                        @if (isset($allData['canEditSupplier']) && $allData['canEditSupplier'])
                            <button type="button" class="btn btn-sm btn-primary"
                                @click="viewMaterial(item.item_code)">
                                <i class="fas fa-eye"></i> 檢視「部品主檔」
                            </button>
                        @endif
                        @if (isset($allData['canEditSupplier']) && $allData['canEditSupplier'])
                            <button type="button" class="btn btn-sm btn-warning" x-show="item.item_code"
                                @click="loadRecommendedSupplier(idx, true)" title="自動推薦供應商和報價（會替換已填寫的內容）">
                                <i class="fas fa-magic"></i> 自動推薦「供應商」和「報價」
                            </button>
                            <!-- 更新「供應商」和「報價」 -->
                            <button type="button" class="btn btn-sm btn-success" x-show="item.id"
                                @click="saveSupplierAndPrice(idx)" title="儲存供應商和報價">
                                <i class="fas fa-save"></i> 儲存
                            </button>
                        @endif
                    </div>
                    <!-- 勾選框 -->
                    @if (!$isStart)
                        <label class="flex items-center cursor-pointer">
                            <input type="checkbox" class="checkbox checkbox-primary" x-model="item.selected"
                                @change="updateSelectedItems()">
                        </label>
                    @endif
                    @if ($isStart)
                        <button type="button" class="btn btn-sm btn-error" @click="removeItem(item._index)">
                            <i class="fas fa-trash"></i> 刪除
                        </button>
                    @endif
                </div>

                <div class="grid grid-cols-12 md:grid-cols-24 gap-2">
                    <!--料號-->
                    <div class="col-span-12 md:col-span-4">
                        <label class="label">料號 <span class="red">*</span></label>
                        <div class="flex items-center gap-2">
                            @if ($isStart)
                                <select class="inventory-code-select flex-1" :name="`detail[${idx}][item_code]`"
                                    :data-item-index="idx" x-model="item.item_code"
                                    @change="onItemCodeSelect(idx, $event)">
                                    <option value="">請輸入搜尋...</option>
                                    <template x-if="item.item_code">
                                        <option :value="item.item_code" x-text="item.item_code" selected></option>
                                    </template>
                                </select>
                            @else
                                <input class="input input-gray3 flex-1" :value="item.item_code" disabled />
                            @endif
                        </div>
                    </div>

                    <!--品名-->
                    <div class="col-span-12 md:col-span-6">
                        <label class="label">品名 <span class="red">*</span></label>
                        @if ($isStart)
                            <select class="inventory-name-select" :name="`detail[${idx}][item_code_display]`"
                                :data-item-index="idx" x-model="item.item_code_display"
                                @change="onItemNameSelect(idx, $event)">
                                <option value="">請輸入搜尋...</option>
                                <template x-if="item.item_code_display">
                                    <option :value="item.item_code_display" x-text="item.item_code_display" selected>
                                    </option>
                                </template>
                            </select>
                        @else
                            <input class="input input-gray3" :value="item.item_code_display" disabled />
                        @endif
                    </div>

                    <!--規格-->
                    <div class="col-span-12 md:col-span-10">
                        <label class="label">規格</label>
                        <input type="text" class="input w-full" :class="isStart ? '' : 'input-gray3'"
                            :name="`detail[${idx}][specification]`" :value="item.specification"
                            :disabled="!isStart" />
                    </div>

                    <!--對應電梯編號-->
                    <div class="col-span-12 md:col-span-4">
                        <label class="label">對應電梯編號</label>
                        @if ($isStart)
                            <select class="select w-full" :name="`detail[${idx}][corresponding_do]`"
                                x-model="item.corresponding_do">
                                <option value="">請選擇</option>
                                <template x-if="item.corresponding_do">
                                    <option :value="item.corresponding_do" x-text="item.corresponding_do" selected>
                                    </option>
                                </template>
                                <template x-for="elevator in getElevatorOptions()" :key="elevator">
                                    <option :value="elevator" x-text="elevator"></option>
                                </template>
                            </select>
                        @else
                            <input class="input input-gray3" :value="item.corresponding_do" disabled />
                        @endif
                    </div>

                    <!--數量-->
                    <div class="col-span-6 md:col-span-4">
                        <label class="label">數量 <span class="red">*</span></label>
                        <input type="number" class="input w-full" :class="isStart ? '' : 'input-gray3'"
                            :name="`detail[${idx}][quantity]`" x-model="item.quantity" :disabled="!isStart" />
                    </div>

                    <!--單位-->
                    <div class="col-span-6 md:col-span-4">
                        <label class="label">單位</label>
                        @if ($isStart)
                            <input type="text" class="input input-gray3 w-full" :name="`detail[${idx}][unit]`"
                                x-model="item.unit" readonly />
                        @else
                            <input type="text" class="input input-gray3" :value="item.unit" disabled />
                        @endif
                    </div>

                    <!--圖號-->
                    <div class="col-span-6 md:col-span-4">
                        <label class="label">圖號</label>
                        <input type="text" class="input w-full" :class="isStart ? '' : 'input-gray3'"
                            :name="`detail[${idx}][drawing_no]`" x-model="item.drawing_no" :disabled="!isStart" />
                    </div>

                    <!--圖號版次-->
                    <div class="col-span-6 md:col-span-4">
                        <label class="label">圖號版次</label>
                        <input type="text" class="input w-full" :class="isStart ? '' : 'input-gray3'"
                            :name="`detail[${idx}][drawing_version]`" x-model="item.drawing_version"
                            :disabled="!isStart" />
                    </div>

                    <!--作業型態-->
                    <div class="col-span-6 md:col-span-4">
                        <label class="label">作業型態</label>
                        <input type="text" class="input w-full" :class="isStart ? '' : 'input-gray3'"
                            :name="`detail[${idx}][operation_type]`" x-model="item.operation_type"
                            :disabled="!isStart" />
                    </div>



                    <!--倉別-->
                    <div class="col-span-6 md:col-span-4">

                        <label class="label">倉別 <span class="red">*</span></label>
                        @if ($isStart)
                            <select class="select w-full" :name="`detail[${idx}][warehouse]`"
                                x-model="item.warehouse">
                                <option value="">請選擇倉庫</option>
                                <template x-if="item.warehouse">
                                    <option :value="item.warehouse" x-text="getWarehouseLabel(item.warehouse)"
                                        selected></option>
                                </template>
                                <template x-for="warehouse in warehouseOptions" :key="warehouse.value">
                                    <option :value="warehouse.value" x-text="warehouse.label"></option>
                                </template>
                            </select>
                        @else
                            <input type="text" class="input input-gray3"
                                :value="getWarehouseLabel(item.warehouse)" disabled />
                        @endif
                    </div>

                    <!-- 預交日-->
                    <div class="col-span-6 md:col-span-4">
                        <label class="label">預定交貨日 <span class="red">*</span></label>
                        <input type="date" class="input w-full" :class="isStart ? '' : 'input-gray3'"
                            :name="`detail[${idx}][delivery_date]`" x-model="item.delivery_date"
                            :disabled="!isStart" :min="getTodayDate()" />
                    </div>

                    @if (isset($allData['canViewSupplier']) && $allData['canViewSupplier'])
                        <!--供應商 (僅採購人員可見)-->
                        <div class="col-span-8 md:col-span-8">
                            <label class="label">供應商 @if (isset($allData['canEditSupplier']) && $allData['canEditSupplier'])
                                    <span class="red">*</span>
                                @endif
                            </label>
                            @if (isset($allData['canEditSupplier']) && $allData['canEditSupplier'])
                                <select :id="'supplier_' + (item.id || item._index)" class="supplier-select"
                                    :name="`detail[${idx}][supplier]`" :data-detail-id="item.id"
                                    :data-detail-index="item._index">
                                    <option value="">請選擇供應商</option>
                                    <template x-if="item.supplier">
                                        <option :value="item.supplier" x-text="item.supplier_display || item.supplier"
                                            selected></option>
                                    </template>
                                </select>
                            @else
                                <input type="text" class="input input-gray3"
                                    :value="item.supplier_display || item.supplier" disabled />
                            @endif
                        </div>

                        <!--報價 (僅採購人員可見)-->
                        <div class="col-span-6 md:col-span-6">
                            <label class="label">報價 (未稅) @if (isset($allData['canEditSupplier']) && $allData['canEditSupplier'])
                                    <span class="red">*</span>
                                @endif
                            </label>
                            @if (isset($allData['canEditSupplier']) && $allData['canEditSupplier'])
                                <input type="number" step="0.01" class="input w-full"
                                    :name="`detail[${idx}][sale_price]`" x-model="item.sale_price"
                                    placeholder="請輸入報價(未稅)"
                                    @input="item.total_sale = (parseFloat(item.sale_price) || 0) * (item.quantity || 0)" />
                            @else
                                <input type="text" class="input input-gray3"
                                    :value="item.sale_price ? parseFloat(item.sale_price).toLocaleString(
                                    'zh-TW', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : ''"
                                    disabled />
                            @endif
                        </div>

                        <!--總報價 (自動計算，僅採購人員可見)-->
                        <div class="col-span-6 md:col-span-6">
                            <label class="label">總報價 (未稅)</label>
                            <input type="text" class="input input-gray3" :name="`detail[${idx}][total_sale]`"
                                :value="(item.total_sale || ((item.sale_price || 0) * (item.quantity || 0))).toLocaleString(
                                    'zh-TW', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"
                                disabled readonly />
                        </div>
                    @endif

                    <!--備註-->
                    <div class="col-span-12 md:col-span-24">
                        <label class="label">備註</label>
                        <textarea class="textarea w-full" :class="isStart ? '' : 'input-gray3'" :name="`detail[${idx}][notes]`"
                            x-model="item.notes" rows="2" :disabled="!isStart"></textarea>
                    </div>

                    <!--附件-->
                    <div class="col-span-12 md:col-span-24">
                        <label class="label">附件</label>
                        @if ($isStart)
                            <!--附件上傳（既有附件 id 需一併送出，否則後端刪除重建後會遺失）-->
                            <div>
                                <template x-for="(att, ai) in (item.attachments || [])" :key="'att-' + idx + '-' + ai">
                                    <input type="hidden" :name="`detail[${idx}][attachments][]`"
                                        :value="att.id" />
                                </template>
                                <input type="file" class="filepond" :name="`detail[${idx}][attachments][]`"
                                    multiple data-max-files="10" data-max-file-size="10MB"
                                    :data-files='JSON.stringify(item.attachments || [])'>
                            </div>
                        @else
                            <!--現有附件列表-->
                            <div>
                                <template x-if="item.attachments && item.attachments.length > 0">
                                    <div class="flex flex-col gap-2">
                                        <template x-for="(attachment, idx) in item.attachments"
                                            :key="idx">
                                            <a :href="attachment.url" target="_blank"
                                                class="flex items-center gap-3 p-3 border border-gray-300 rounded-lg hover:bg-gray-50 hover:border-blue-400 transition-all group">
                                                {{-- 檔案圖示 --}}
                                                <div
                                                    class="flex-shrink-0 w-10 h-10 flex items-center justify-center bg-blue-100 rounded-lg group-hover:bg-blue-200">
                                                    <i class="mime-icon" :class="attachment.type"></i>
                                                </div>
                                                {{-- 檔案資訊 --}}
                                                <div class="flex-1 min-w-0">
                                                    <div class="font-medium text-gray-900 md:truncate"
                                                        x-text="attachment.name"></div>
                                                    <div class="text-sm text-gray-500 ft13"
                                                        x-text="attachment.size_formatted"></div>
                                                </div>
                                                {{-- 下載圖示 --}}
                                                <div class="flex-shrink-0">
                                                    <i
                                                        class="fa-solid fa-download text-gray-400 group-hover:text-blue-600"></i>
                                                </div>
                                            </a>
                                        </template>
                                    </div>
                                </template>
                                <template x-if="!item.attachments || item.attachments.length === 0">
                                    <div class="border border-gray-300 rounded-lg text-gray-400 text-center py-4">無檔案
                                    </div>
                                </template>
                            </div>
                        @endif
                    </div>

                    <!--子項目區塊-->
                    <div class="z-0 col-span-12 md:col-span-24 sub-items-section"
                        x-show="item.sub_items && item.sub_items.length > 0">
                        <div class="border-l-4 border-blue-500 pl-4 mt-4">

                            <template x-for="(subItem, subIdx) in item.sub_items" :key="subItem._index || subIdx">
                                <div class="bg-gray-50 p-3 mb-2 rounded border border-gray-200">
                                    <div class="flex justify-between items-center mb-2">
                                        <span class="text-sm font-semibold">子項目 <span
                                                x-text="subIdx + 1"></span></span>
                                        @if ($isStart)
                                            <button type="button" class="btn btn-xs btn-error"
                                                @click="removeSubItem(item._index, subItem._index)">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        @endif
                                    </div>

                                    <div class="grid grid-cols-12 md:grid-cols-24 gap-2">
                                        <input type="hidden"
                                            :name="`detail[${idx}][sub_items][${subIdx}][parent_item]`"
                                            :value="item.item_code" />
                                        <!--階層-->
                                        <div class="col-span-3 md:col-span-3">
                                            <label class="label text-xs">階層</label>
                                            <input type="number" class="input input-sm w-full"
                                                :class="isStart ? '' : 'input-gray3'"
                                                :name="`detail[${idx}][sub_items][${subIdx}][level]`"
                                                x-model="subItem.level" :readonly="!isStart" :disabled="!isStart"
                                                min="1" />
                                        </div>
                                        <!--料號-->
                                        <div class="col-span-12 md:col-span-3">
                                            <label class="label text-xs">料號</label>
                                            @if ($isStart)
                                                <select class="sub-inventory-code-select"
                                                    :name="`detail[${idx}][sub_items][${subIdx}][item_name]`"
                                                    :data-parent-index="idx" :data-sub-index="subIdx"
                                                    x-model="subItem.item_name"
                                                    @change="onSubItemCodeSelect(idx, subIdx, $event)">
                                                    <option value="">請輸入搜尋...</option>
                                                    <template x-if="subItem.item_name">
                                                        <option :value="subItem.item_name" x-text="subItem.item_name"
                                                            selected></option>
                                                    </template>
                                                </select>
                                            @else
                                                <input type="text" class="input input-sm input-gray3 w-full"
                                                    :value="subItem.item_name" disabled />
                                            @endif
                                        </div>

                                        <!--品名-->
                                        <div class="col-span-12 md:col-span-3">
                                            <label class="label text-xs">品名</label>
                                            @if ($isStart)
                                                <select class="sub-inventory-name-select"
                                                    :name="`detail[${idx}][sub_items][${subIdx}][item_name_display]`"
                                                    :data-parent-index="idx" :data-sub-index="subIdx"
                                                    x-model="subItem.item_name_display"
                                                    @change="onSubItemNameSelect(idx, subIdx, $event)">
                                                    <option value="">請輸入搜尋...</option>
                                                    <template x-if="subItem.item_name_display">
                                                        <option :value="subItem.item_name_display"
                                                            x-text="subItem.item_name_display" selected></option>
                                                    </template>
                                                </select>
                                            @else
                                                <input type="text" class="input input-sm input-gray3 w-full"
                                                    :value="subItem.item_name_display" disabled />
                                            @endif
                                        </div>

                                        <!--規格-->
                                        <div class="col-span-12 md:col-span-6">
                                            <label class="label text-xs">規格</label>
                                            <input type="text" class="input input-sm w-full"
                                                :class="isStart ? '' : 'input-gray3'"
                                                :name="`detail[${idx}][sub_items][${subIdx}][specification]`"
                                                x-model="subItem.specification" :readonly="!isStart"
                                                :disabled="!isStart" />
                                        </div>

                                        <!--數量-->
                                        <div class="col-span-6 md:col-span-3">
                                            <label class="label text-xs">數量</label>
                                            <input type="number" class="input input-sm w-full"
                                                :class="isStart ? '' : 'input-gray3'"
                                                :name="`detail[${idx}][sub_items][${subIdx}][quantity]`"
                                                x-model="subItem.quantity" :readonly="!isStart"
                                                :disabled="!isStart" />
                                        </div>

                                        <!--單位-->
                                        <div class="col-span-6 md:col-span-3">
                                            <label class="label text-xs">單位</label>
                                            @if ($isStart)
                                                <input type="text" class="input input-sm input-gray3 w-full"
                                                    :name="`detail[${idx}][sub_items][${subIdx}][unit]`"
                                                    x-model="subItem.unit" readonly />
                                            @else
                                                <input type="text" class="input input-sm input-gray3 w-full"
                                                    :value="subItem.unit" disabled />
                                            @endif
                                        </div>

                                        <!--圖號-->
                                        <div class="col-span-6 md:col-span-3">
                                            <label class="label text-xs">圖號</label>
                                            <input type="text" class="input input-sm w-full"
                                                :class="isStart ? '' : 'input-gray3'"
                                                :name="`detail[${idx}][sub_items][${subIdx}][drawing_no]`"
                                                x-model="subItem.drawing_no" :readonly="!isStart"
                                                :disabled="!isStart" />
                                        </div>

                                        <!--圖號版次-->
                                        <div class="col-span-3 md:col-span-3">
                                            <label class="label text-xs">圖號版次</label>
                                            <input type="text" class="input input-sm w-full"
                                                :class="isStart ? '' : 'input-gray3'"
                                                :name="`detail[${idx}][sub_items][${subIdx}][drawing_version]`"
                                                x-model="subItem.drawing_version" :readonly="!isStart"
                                                :disabled="!isStart" />
                                        </div>

                                        <!--作業別-->
                                        <div class="col-span-6 md:col-span-4">
                                            <label class="label text-xs">作業別</label>
                                            <input type="text" class="input input-sm w-full"
                                                :class="isStart ? '' : 'input-gray3'"
                                                :name="`detail[${idx}][sub_items][${subIdx}][operation_type]`"
                                                x-model="subItem.operation_type" :readonly="!isStart"
                                                :disabled="!isStart" />
                                        </div>

                                        <!--備註-->
                                        <div class="col-span-6 md:col-span-14">
                                            <label class="label text-xs">備註</label>
                                            <input type="text" class="input input-sm w-full"
                                                :class="isStart ? '' : 'input-gray3'"
                                                :name="`detail[${idx}][sub_items][${subIdx}][notes]`"
                                                x-model="subItem.notes" :readonly="!isStart"
                                                :disabled="!isStart" />
                                        </div>



                                        <!--是否組立-->
                                        <div class="col-span-6 md:col-span-3 flex items-center">
                                            <label class="checkbox-wrapper">
                                                <input type="checkbox"
                                                    :name="`detail[${idx}][sub_items][${subIdx}][is_assembly]`"
                                                    x-model="subItem.is_assembly" :checked="subItem.is_assembly"
                                                    :disabled="!isStart" />
                                                <span class="text-xs">組立品</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                    <!--新增子項目按鈕-->
                    @if ($isStart)
                        <div class="col-span-12 md:col-span-24 flex justify-center mt-1">
                            <button type="button" class="btn btn-sm btn-secondary" @click="addSubItem(item._index)">
                                <i class="fas fa-plus"></i> 新增子項目
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </template>
        @if ($isStart)
            <button type="button" class="btn btn-sm btn-primary mt-2" @click="addItem()">
                <i class="fas fa-plus"></i> 新增項目
            </button>
        @endif

        <!--明細項目-->
        <x-approval.title text="">
            @if (!$isStart)
                <div class="z-0  flex gap-2">
                    <button type="button" class="btn btn-sm btn-secondary" @click="toggleSelectAll()">
                        <i class="fas fa-check-square"></i> <span x-text="allSelected ? '取消全選' : '全選'"></span>
                    </button>
                    <button type="button" class="btn btn-sm btn-success" @click="exportToExcel()"
                        :disabled="selectedItemIds.length === 0">
                        <i class="fas fa-file-excel"></i> 匯出選中項目
                    </button>
                </div>
            @endif
        </x-approval.title>

        <!-- 批量更新供應商和報價 -->
        @if (isset($allData['canEditSupplier']) && $allData['canEditSupplier'] && !$isStart)
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4" x-show="selectedItemIds.length > 0">
                <div class="mb-3">
                    <div class="flex items-center gap-4 mb-2">
                        <i class="fas fa-info-circle text-blue-600"></i>
                        <span class="text-blue-800 font-semibold">已選擇 <span x-text="selectedItemIds.length"></span>
                            個項目</span>
                    </div>
                    <div class="ml-8 text-sm text-gray-700">
                        <span x-text="getSelectedItemsDisplay()"></span>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- 批量更新供應商 -->
                    <div class="bg-white rounded-lg p-4 border border-gray-200">
                        <h5 class="font-bold text-gray-700 mb-3">
                            <i class="fas fa-building text-blue-600"></i> 批量更新供應商
                        </h5>
                        <div class="space-y-3">
                            <select id="batch-supplier-select" class="w-full" x-ref="batchSupplierSelect">
                                <option value="">請選擇供應商</option>
                            </select>
                            <div class="flex gap-2">
                                <button type="button" class="btn btn-sm btn-success flex-1"
                                    @click="batchUpdateSupplier()">
                                    <i class="fas fa-check"></i> 確定
                                </button>
                                <button type="button" class="btn btn-sm btn-secondary flex-1"
                                    @click="cancelBatchSupplier()">
                                    <i class="fas fa-times"></i> 取消
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- 批量更新報價 -->
                    <div class="bg-white rounded-lg p-4 border border-gray-200">
                        <h5 class="font-bold text-gray-700 mb-3">
                            <i class="fas fa-dollar-sign text-green-600"></i> 批量更新報價
                        </h5>
                        <div class="space-y-3">
                            <input type="number" step="0.01" class="input w-full" x-model="batchPrice"
                                placeholder="請輸入報價(未稅)" />
                            <div class="flex gap-2">
                                <button type="button" class="btn btn-sm btn-success flex-1"
                                    @click="batchUpdatePrice()">
                                    <i class="fas fa-check"></i> 確定
                                </button>
                                <button type="button" class="btn btn-sm btn-secondary flex-1"
                                    @click="cancelBatchPrice()">
                                    <i class="fas fa-times"></i> 取消
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

    </x-approval.detail>


    <!-- 供應商統計彙整表: 具有檢視供應商權限 -->
    @if (isset($allData['canViewSupplier']) && $allData['canViewSupplier'])
        <x-approval.title text="供應商統計彙整">
            <!-- @if (isset($allData['canEditSupplier']) && $allData['canEditSupplier'] && !$isStart)
<div class="flex gap-2">
            <button type="button"
                    class="btn btn-sm btn-success"
                    @click="batchSaveAllSupplierAndPrice()"
                    :disabled="!hasItemsToSave()"
                    title="批量儲存所有項目的供應商和報價">
                <i class="fas fa-save"></i> 批量儲存全部
            </button>
        </div>
@endif -->
        </x-approval.title>

        <div class="overflow-x-auto bg-white rounded-lg shadow">
            <template x-if="getGroupedBySupplier().length === 0">
                <div class="p-8 text-center text-gray-500">
                    <i class="fas fa-info-circle text-3xl mb-2"></i>
                    <p>暫無供應商資料</p>
                </div>
            </template>

            <template x-for="(group, groupIdx) in getGroupedBySupplier()" :key="groupIdx">
                <div class="mb-6 border border-gray-200 rounded-lg">
                    <!-- 供應商標題 -->
                    <div class="px-4 py-3 border-b"
                        :class="group.status === 'no_supplier' ?
                            'bg-gradient-to-r from-orange-50 to-orange-100 border-orange-200' :
                            group.status === 'all_have_price' ?
                            'bg-gradient-to-r from-green-50 to-green-100 border-green-200' :
                            'bg-gradient-to-r from-blue-50 to-blue-100 border-blue-200'">
                        <div class="flex justify-between items-center">
                            <h3 class="font-bold text-lg"
                                :class="group.status === 'no_supplier' ?
                                    'text-orange-900' :
                                    group.status === 'all_have_price' ?
                                    'text-green-900' :
                                    'text-blue-900'">
                                <i class="mr-2"
                                    :class="group.status === 'no_supplier' ?
                                        'fas fa-exclamation-triangle' :
                                        group.status === 'all_have_price' ?
                                        'fas fa-check-circle' :
                                        'fas fa-question-circle'"></i>
                                <span x-text="group.supplier_display || group.supplier || '未指定供應商'"></span>
                            </h3>
                            <!-- gpo_no 採購單號 -->
                            <div class="flex items-center gap-4">
                                <!-- 已有採購單號時：顯示單號和更新按鈕 -->
                                <template x-if="group.gpo_no">
                                    <div class="flex items-center gap-3">
                                        <div class="text-green-700 font-bold">
                                            採購單號：<span x-text="group.gpo_no"></span>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-warning"
                                            @click="updatePurchaseOrder(group)"
                                            :disabled="updatingPurchaseOrder === group.supplier">
                                            <i class="fas fa-sync-alt"
                                                :class="updatingPurchaseOrder === group.supplier ? 'fa-spin' : ''"></i>
                                            <span
                                                x-text="updatingPurchaseOrder === group.supplier ? '更新中...' : '更新採購單'"></span>
                                        </button>
                                    </div>
                                </template>

                                <!-- 未有採購單號時：顯示輸入框和創建按鈕 -->
                                <template x-if="!group.gpo_no && mainData.is_neworold == 2">
                                    <div class="flex items-center gap-2">
                                        <label class="text-sm font-medium text-gray-700">
                                            採購單號：
                                        </label>
                                        <input type="text" x-model="manualGpoNo[group.supplier]"
                                            placeholder="留空自動生成或手動輸入"
                                            class="input input-sm input-bordered border-blue-400 w-52"
                                            maxlength="50" />
                                        <button type="button" class="btn btn-sm btn-primary"
                                            @click="createPurchaseOrder(group)"
                                            :disabled="updatingPurchaseOrder === group.supplier">
                                            <i class="fas fa-plus"
                                                :class="updatingPurchaseOrder === group.supplier ? 'fa-spin fa-spinner' : ''"></i>
                                            <span
                                                x-text="updatingPurchaseOrder === group.supplier ? '創建中...' : '創建採購單'"></span>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- 明細表格 -->
                    <table class="table table-sm w-full">
                        <thead>
                            <tr class="bg-gray-100">
                                <th class="w-12 text-center">#</th>
                                <th class="min-w-[120px]">料號</th>
                                <th class="min-w-[120px]">品名</th>
                                <th class="min-w-[150px]">規格</th>
                                <th class="w-24 text-center">數量</th>
                                <th class="w-20 text-center">單位</th>
                                <th class="w-32 text-right">報價(未稅)</th>
                                <th class="w-32 text-right">總報價(未稅)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(item, itemIdx) in group.items" :key="itemIdx">
                                <tr class="hover:bg-gray-50">
                                    <td class="text-center text-gray-500" x-text="itemIdx + 1"></td>
                                    <td>
                                        <div class="font-medium" x-text="item.item_code || '-'"></div>
                                    </td>
                                    <td>
                                        <div class="font-medium" x-text="item.item_code_display || '-'"></div>
                                    </td>
                                    <td>
                                        <div class="text-sm text-gray-600" x-text="item.specification || '-'"></div>
                                    </td>
                                    <td class="text-center">
                                        <span class="font-semibold"
                                            x-text="item.quantity ? parseFloat(item.quantity).toLocaleString('zh-TW', {maximumFractionDigits: 0}) : '-'"></span>
                                    </td>
                                    <td class="text-center text-gray-600" x-text="item.unit || '-'"></td>
                                    <td class="text-right">
                                        <span class="text-blue-600 font-medium"
                                            x-text="item.sale_price ? (mainData.is_neworold == 2 ? 'RMB$ ' : 'NT$ ') + parseFloat(item.sale_price).toLocaleString('zh-TW', {minimumFractionDigits: 2}) : '-'"></span>
                                    </td>
                                    <td class="text-right">
                                        <span class="text-green-600 font-semibold"
                                            x-text="(item.total_sale || ((item.sale_price || 0) * (item.quantity || 0))) ? (mainData.is_neworold == 2 ? 'RMB$ ' : 'NT$ ') + parseFloat(item.total_sale || ((item.sale_price || 0) * (item.quantity || 0))).toLocaleString('zh-TW', {minimumFractionDigits: 2}) : '-'"></span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                        <tfoot>
                            <tr class="font-bold"
                                :class="group.status === 'no_supplier' ?
                                    'bg-orange-50' :
                                    group.status === 'all_have_price' ?
                                    'bg-green-50' :
                                    'bg-blue-50'">
                                <td colspan="7" class="text-right pr-4">供應商小計(未稅)：</td>
                                <td class="text-right"
                                    :class="group.status === 'no_supplier' ?
                                        'text-orange-700' :
                                        group.status === 'all_have_price' ?
                                        'text-green-700' :
                                        'text-blue-700'">
                                    <span
                                        x-text="(mainData.is_neworold == 2 ? 'RMB$ ' : 'NT$ ') + group.total.toLocaleString('zh-TW', {minimumFractionDigits: 2})"></span>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </template>

            <!-- 總計 -->
            <div class="bg-gradient-to-r from-green-50 to-green-100 px-6 py-4 border-t-2 border-green-300">
                <div class="flex justify-between items-center">
                    <h3 class="font-bold text-xl text-green-900">
                        <i class="fas fa-calculator mr-2"></i>總計(未稅):
                    </h3>
                    <div class="text-2xl font-bold text-green-700">
                        <span
                            x-text="(mainData.is_neworold == 2 ? 'RMB$ ' : 'NT$ ') + getGrandTotal().toLocaleString('zh-TW', {minimumFractionDigits: 2})"></span>
                    </div>
                </div>
            </div>
        </div>
    @endif


</x-approval-form>
