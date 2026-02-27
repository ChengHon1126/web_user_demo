<form x-data="form()" method="dialog" autocomplete="off" @submit.prevent="submit">
    <input type="hidden" x-ref="isEdit" value="{{ $isEdit ? '1' : '0' }}" />
    @if($isEdit)
        <input type="hidden" name="id" x-ref="id" value="{{ $data->id }}" />
        <input type="hidden" name="status" value="{{ $data->status }}" />
        <input type="hidden" name="equipment_type_id" value="{{ $data->equipment_type_id }}" />
    @endif
    <div class="modal-header">
        <h3 x-ref="title" class="text-lg pb-1.5">{{ $isEdit ? '編輯設備' : '新增設備' }}</h3>
    </div>
    <div class="modal-body">
        <fieldset class="fieldset">
            <div class="grid grid-cols-3 gap-2">
                @if(!$isEdit)
                    <div>
                        <label class="label">設備類型<span class="text-error">*</span></label>
                        <select name="equipment_type_id" class="tomselect" required
                                @change="updateGeneralNoPreview();updateItNoPreview()">
                            <option value="">請選擇設備類型</option>
                            @foreach($equipmentTypes as $type)
                                <option value="{{ $type->id }}" data-category="{{ $type->category }}">
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">入庫日期<span class="text-error">*</span></label>
                        <div class="relative">
                            <input type="text" class="input txt datepicker w-full" name="stock_in_date"
                                value="{{ now()->format('Y-m-d') }}" required
                                @change="updateGeneralNoPreview();updateItNoPreview()"/>
                        </div>
                    </div>
                @else
                    <div>
                        <label class="label">設備類型</label>
                        <input type="text" class="input w-full input-gray pointer-events-none"
                               value="{{ $categoryLabel ?? '' }}" readonly tabindex="-1" />
                        <p class="text-xs text-base-content/60 mt-1">設備類型一旦建立即無法修改</p>
                    </div>
                    <div>
                        <label class="label">入庫日期</label>
                        <input type="text" name="stock_in_date" class="input w-full input-gray pointer-events-none"
                               value="{{ $data->stock_in_date->format('Y-m-d') ?? '' }}" readonly tabindex="-1" />
                        <p class="text-xs text-base-content/60 mt-1">入庫日期一旦建立即無法修改</p>
                    </div>
                @endif
                <div>
                    <label class="label">狀態<span class="text-error">*</span></label>
                    <input type="text" class="input w-full input-gray pointer-events-none"
                           value="{{ $isEdit ? $data->getStatusLabel() : '可用' }}" readonly tabindex="-1">
                    <p class="text-xs text-base-content/60 mt-1">不可手動調整</p>
                </div>
                <div>
                    <label class="label">品牌</label>
                    <input type="text" name="brand" class="input w-full"
                           value="{{ $isEdit ? $data->brand ?? '' : '' }}"
                           placeholder="範例：Dell, HP, Lenovo" />
                </div>
                <div>
                    <label class="label">型號</label>
                    <input type="text" name="model" class="input w-full"
                           value="{{ $isEdit ? $data->model ?? '' : '' }}"
                           placeholder="範例：HP 250" />
                </div>
                <div>
                    <label class="label">設備序號</label>
                    <input type="text" name="serial_no" class="input w-full"
                           value="{{ $isEdit ? $data->serial_no ?? '' : '' }}"
                           placeholder="請輸入設備序號" />
                    <p class="text-xs text-base-content/60 mt-1" >
                        代表設備的身份證，例如:S/N, IMEI, MAC Address, License Key
                    </p>
                </div>
                <div class="col-span-3">
                    <label class="label">規格</label>
                    <input type="text" name="specs" class="input w-full"
                           value="{{ $isEdit ? $data->specs ?? '' : '' }}"
                              placeholder="範例：Intel i7-1165G7/16GB/512GB" />
                </div>
                <div>
                    <label class="label">廠商統編</label>
                    <input type="text" name="vendor_tax_id" x-ref="vendor_tax_id"
                           class="input w-full" value="{{ $isEdit ? $data->vendor_tax_id : '' }}"
                           placeholder="請輸入廠商統編" x-on:input.debounce.500ms="validateBizPartner($event.target.value)" />
                    <div x-show="vendorValidation.show" :class="vendorValidation.isValid ? 'green' : 'red'"
                         class="text-sm mt-1 whitespace-nowrap">
                        <span x-html="vendorValidation.message"></span>
                    </div>
                </div>
                <div>
                    <label class="label">購買金額</label>
                    <div class="relative">
                        <input type="number" name="purchase_price" class="input w-full pr-12"
                               value="{{ $isEdit ? $data->purchase_price ?? 0 : 0 }}"
                               placeholder="0.00"
                               step="0.01"
                               min="0" />
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-sm text-base-content/60">元</span>
                    </div>
                </div>
                <div>
                    <label class="label">保固月數</label>
                    <div class="relative">
                        <input type="number" name="warranty_months" class="input w-full pr-12"
                               value="{{ $isEdit ? $data->warranty_months ?? 0 : 0 }}"
                               placeholder="0"
                               min="0" />
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-sm text-base-content/60">個月</span>
                    </div>
                </div>
                @if(!$isEdit)
                    <div>
                        <label class="label">
                            總務編號<span class="text-error">*</span>
                            <span class="loading loading-spinner loading-xs" x-show="isLoadingGeneralNo"></span>
                        </label>
                        <div class="flex items-center gap-2">
                            <input type="text" name="general_no"
                                   x-model="generalNoPreview"
                                   class="input w-full"
                                   tabindex="-1" required
                                   placeholder="請選擇設備類型和入庫日期" />
                        </div>
                        <p class="text-xs text-base-content/60 mt-1" x-show="generalNoBreakdown">
                            格式: <code x-text="generalNoBreakdown"></code>
                        </p>
                    </div>
                    <div>
                        <label class="label">
                            資訊編號<span class="text-error">*</span>
                            <span class="loading loading-spinner loading-xs" x-show="isLoadingItNo"></span>
                        </label>
                        <div class="flex items-center gap-2">
                            <input type="text" name="it_no"
                                   x-model="itNoPreview"
                                   class="input w-full"
                                   tabindex="-1" required
                                   placeholder="請選擇設備類型和入庫日期" />
                        </div>
                        <p class="text-xs text-base-content/60 mt-1" x-show="itNoBreakdown">
                            格式: <code x-text="itNoBreakdown"></code>
                        </p>
                    </div>
                @else
                    <div>
                        <label class="label">總務編號</label>
                        <input type="text" name="general_no" class="input w-full input-gray pointer-events-none"
                               value="{{ $data->general_no ?? '' }}" readonly tabindex="-1" />
                        <p class="text-xs text-base-content/60 mt-1">總務編號一旦建立即無法修改</p>
                    </div>
                    <div>
                        <label class="label">資訊編號</label>
                        <input type="text" name="it_no" class="input w-full input-gray pointer-events-none"
                               value="{{ $data->it_no ?? '' }}" readonly tabindex="-1" />
                        <p class="text-xs text-base-content/60 mt-1">資訊編號一旦建立即無法修改</p>
                    </div>
                @endif
                <div>
                    <label class="label">T8卡片代碼</label>
                    <input type="text" name="t8_code" class="input w-full"
                           value="{{ $isEdit ? $data->t8_code ?? '' : '' }}"
                           placeholder="請輸入T8卡片代碼" />
                </div>
                <div class="col-span-3">
                    <label class="label">備註</label>
                    <textarea name="remarks" class="textarea w-full" rows="2"
                              placeholder="其他補充說明">{{ $isEdit ? $data->remarks ?? '' : '' }}</textarea>
                </div>
            </div>
        @if ($isEdit)
            @if ($categoryLabel === '行動裝置')
                <div id="bodySection">
                    <hr class="my-2 border-gray-300" />
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <h3 class="ft16 font-bold">門號明細 (共{{ $detailCount }}筆)</h3>
                        <div>
                            <button type="button" class="btn btn-sm btn-primary rounded-full" @click="addDetail('{{$categoryLabel}}')">新增明細</button>
                        </div>
                    </div>
                    <div x-ref="detailTable" class="!h-auto nsort"></div>
                </div>
            @endif
        @endif
        </fieldset>
    </div>
    <div class="modal-footer">
        <button type="submit" class="btn btn-accent flex-1" x-ref="btn">{{ $isEdit ? '儲存' : '新增' }}</button>
    </div>
</form>
