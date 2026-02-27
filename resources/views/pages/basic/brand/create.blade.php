<form x-data="createForm()" method="dialog" autocomplete="off" @submit.prevent="submit">
    <input type="text" name="fid" value="{{ $data?->id ?? '' }}" hidden />
    <div class="modal-header">
        <h3 x-ref="title" class="text-lg pb-1">新增品牌</h3>
    </div>
    <div class="modal-body">
        <fieldset class="fieldset">
            <div class="grid grid-cols-3 gap-2">

                <div>
                    <label class="label">品牌名稱</label>
                    <input type="text" name="name" class="input w-full" placeholder="請輸入供應商名稱"
                        value="{{ $data?->name ?? '' }}" required />
                </div>
                <div>
                    <label class="label">品牌名稱(英文)</label>
                    <input type="text" name="name_en" class="input w-full" placeholder="請輸入品牌名稱(英文)"
                        value="{{ $data?->name_en ?? '' }}" required />
                </div>
                <div>
                    <label class="label">產地</label>
                    <input type="text" name="country" class="input w-full" placeholder="請輸入產地"
                        value="{{ $data?->country ?? '' }}" />
                </div>
            </div>
            @if ($isEdit)
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="label">狀態</label>
                        <select name="is_active" class="tomselect">
                            <option value="1" {{ $data->is_active ? 'selected' : '' }}>啟用</option>
                            <option value="0" {{ !$data->is_active ? 'selected' : '' }}>停用</option>
                        </select>
                    </div>
                </div>
            @endif
        </fieldset>
    </div>
    <div class="modal-footer">
        <button type="submit" class="btn btn-accent flex-1" x-ref="btn">
            {{ $isEdit ? '儲存' : '新增' }}
        </button>
    </div>
</form>
