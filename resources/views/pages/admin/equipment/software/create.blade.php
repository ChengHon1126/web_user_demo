<form x-data="form()" method="dialog" autocomplete="off" @submit.prevent="submit">
    @if($isEdit)
        <input type="hidden" name="id" value="{{ $data->id ?? '' }}" />
    @endif
    <div class="modal-header">
        <h3 x-ref="title" class="text-lg pb-1.5">{{ $isEdit ? '編輯軟體' : '新增軟體' }}</h3>
    </div>
    <div class="modal-body">
        <fieldset class="fieldset">
            <div>
                <label class="label">狀態</label>
                <select name="is_active" class="select w-full">
                    <option value="1" {{ $isEdit && ($data->is_active ?? 1) == 1 ? 'selected' : '' }}>啟用</option>
                    <option value="0" {{ $isEdit && ($data->is_active ?? 1) == 0 ? 'selected' : '' }}>停用</option>
                </select>
            </div>
            <div>
                <label class="label">軟體名稱</label>
                <select name="equipment_software_type_id" class="tomselect" required>
                    @foreach($softwareTypes as $id => $name)
                        <option value="{{ $id }}" {{ ($data->equipment_software_type_id ?? '') == $id ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">序號 <span class="text-error">*</span></label>
                <input type="text" name="serial_number" class="input w-full" required value="{{ $isEdit ? $data->serial_number : '' }}" placeholder="請輸入軟體序號" />
            </div>

            <div>
                <label class="label">備註</label>
                <textarea name="remarks" class="textarea w-full" rows="3"
                          placeholder="請輸入備註說明">{{ $isEdit ? $data->remarks ?? '' : '' }}</textarea>
            </div>
        </fieldset>
    </div>
    <div class="modal-footer">
        <button type="submit" class="btn btn-accent flex-1" x-ref="btn">送出</button>
    </div>
</form>
