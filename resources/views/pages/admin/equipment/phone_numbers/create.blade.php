<form x-data="detailForm()" method="dialog" autocomplete="off" @submit.prevent="submit">
    <input type="hidden" name="equipment_id" value="{{ $equipment_id }}" />
    @if($isEdit)
        <input type="hidden" name="id" value="{{ $data->id ?? '' }}" />
    @endif
    <div class="modal-header">
        <h3 class="text-lg pb-1.5 font-bold">{{ $isEdit ? '編輯門號' : '新增門號' }}</h3>
    </div>
    <div class="modal-body">
        <fieldset class="fieldset grid grid-cols-6 gap-2">
            <div class="md:col-span-6">
                <label class="label">狀態<span class="text-error">*</span></label>
                <select name="status" class="tomselect">
                    <option value="active" {{ $isEdit && $data->status == 'active' ? 'selected' : '' }}>正常</option>
                    <option value="suspended" {{ $isEdit && $data->status == 'suspended' ? 'selected' : '' }}>停話</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="label">門號<span class="text-error">*</span></label>
                <input type="text" name="phone_number" class="input w-full"
                       value="{{ $isEdit ? $data->phone_number ?? '' : '' }}"
                       required
                       pattern="09\d{8}"
                       title="請輸入有效的臺灣手機號碼（09開頭的10碼數字）"
                       placeholder="請輸入門號（例如：0912345678）"
                       maxlength="10" />
            </div>
            <div class="md:col-span-2">
                <label class="label">電信業者</label>
                <select name="telecom_operator" class="tomselect">
                    <option value="中華電信" {{ $isEdit && $data->telecom_operator == '中華電信' ? 'selected' : '' }}>中華電信</option>
                    <option value="遠傳電信" {{ $isEdit && $data->telecom_operator == '遠傳電信' ? 'selected' : '' }}>遠傳電信</option>
                    <option value="臺灣大哥大" {{ $isEdit && $data->telecom_operator == '臺灣大哥大' ? 'selected' : '' }}>臺灣大哥大</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="label">資費方案名稱</label>
                <input type="text" name="plan_name" class="input w-full" value="{{ $isEdit ? $data->plan_name ?? '' : '' }}" placeholder="請輸入資費方案名稱" />
            </div>
            <div class="md:col-span-2">
                <label class="label">月租費</label>
                <input type="number" name="monthly_fee" class="input w-full" min="0" value="{{ $isEdit ? $data->monthly_fee ?? '' : '' }}" placeholder="請輸入月租費" />
            </div>
            <div class="col-span-2">
                <label class="label">合約起始日</label>
                <div class="relative">
                    <input type="text" class="input txt datepicker" name="contract_start_date" placeholder="範例：2025-01-01"
                     value="{{ $isEdit ? $data->formatted_start_date ?? '' : '' }}"/>
                    <div class="clearDate absolute right-0 top-1/2 -translate-y-1/2 cursor-pointer hover:scale-[105%] transition-all"
                         @click="contract_start_date=''"
                         x-show="contract_start_date" title="清除日期"><i class="fa-solid fa-xmark ft16 p-2"></i></div>
                </div>
            </div>
            <div class="col-span-2">
                <label class="label">合約到期日</label>
                <div class="relative">
                    <input type="text" class="input txt datepicker" name="contract_end_date" placeholder="範例：2025-01-01"
                     value="{{ $isEdit ? $data->formatted_end_date ?? '' : '' }}"/>
                    <div class="clearDate absolute right-0 top-1/2 -translate-y-1/2 cursor-pointer hover:scale-[105%] transition-all"
                         @click="contract_end_date=''"
                         x-show="contract_end_date" title="清除日期"><i class="fa-solid fa-xmark ft16 p-2"></i></div>
                </div>
            </div>
            <div class="md:col-span-6">
                <label class="label">備註</label>
                <textarea name="remarks" class="textarea-sm textarea w-full h-24 !cursor-text" rows="4" placeholder="請輸入備註內容">{{ $isEdit ? $data->remarks ?? '' : '' }}</textarea>
            </div>
        </fieldset>
    </div>
    <div class="modal-footer">
        <button type="submit" class="btn btn-accent flex-1" x-ref="btn">{{ $isEdit ? '儲存' : '新增' }}</button>
    </div>
</form>
