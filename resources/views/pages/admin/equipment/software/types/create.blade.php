<form x-data="form()" method="dialog" autocomplete="off" @submit.prevent="submit">
    @if($isEdit)
        <input type="hidden" name="id" value="{{ $data->id ?? '' }}" />
    @endif
    <div class="modal-header">
        <h3 x-ref="title" class="text-lg pb-1.5">{{ $isEdit ? '編輯軟體類別' : '新增軟體類別' }}</h3>
    </div>
    <div class="modal-body">
        <fieldset class="fieldset">
            <div>
                <label class="label">類別代碼 <span class="text-error">*</span></label>
                <input type="text" name="code" class="input w-full" value="{{ $isEdit ? $data->code ?? '' : '' }}"
                       placeholder="請輸入類別代碼" required />
            </div>

            <div>
                <label class="label">軟體名稱 <span class="text-error">*</span></label>
                <input type="text" name="name" class="input w-full"
                       value="{{ $isEdit ? $data->name ?? '' : '' }}"
                       placeholder="請輸入軟體名稱"
                       required />
            </div>
            <div>
                <label class="label">備註</label>
                <textarea name="remarks" class="textarea w-full" rows="3"
                          placeholder="請輸入備註">{{ $isEdit ? $data->remarks ?? '' : '' }}</textarea>
            </div>
        </fieldset>
    </div>
    <div class="modal-footer">
        <button type="submit" class="btn btn-accent flex-1" x-ref="btn">送出</button>
    </div>
</form>
