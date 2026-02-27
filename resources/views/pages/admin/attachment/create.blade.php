<form x-data="form()" method="dialog" autocomplete="off" @submit.prevent="submit">
    @if($isEdit)
        <input type="hidden" name="id" value="{{ $data->id ?? '' }}" />
    @endif
    <div class="modal-header">
        <h3 x-ref="title" class="text-lg pb-1.5">新增表單</h3>
    </div>
    <div class="modal-body">
        <fieldset class="fieldset">
            <div>
                <label class="label">標題</label>
                <input type="text" name="title" class="input w-full" value="{{ $isEdit ? $data->title ?? '' : '' }}" placeholder="請輸入標題" />
            </div>
            <div>
                <label class="label">是否置頂</label>
                <select name="is_pinned" class="tomselect">
                    <option value="0" {{ $isEdit && $data->is_pinned == 2 ? 'selected' : '' }}>否</option>
                    <option value="1" {{ $isEdit && $data->is_pinned == 1 ? 'selected' : '' }}>是</option>
                </select>
            </div>
            <div class="input9">
                <label class="label">附件</label>
                <input type="file" name="attachment" class="file-input file:[color:#777] file:font-medium w-full" />
            </div>
        </fieldset>
    </div>
    <div class="modal-footer">
        <button type="submit" class="btn btn-accent flex-1" x-ref="btn">送出</button>
    </div>
</form>
