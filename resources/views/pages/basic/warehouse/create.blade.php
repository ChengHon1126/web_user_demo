<form x-data="createForm()" method="dialog" autocomplete="off" @submit.prevent="submit">
    <input type="text" name="fid" value="{{ $data?->id ?? '' }}" hidden />
    <div class="modal-header">
        <h3 x-ref="title" class="text-lg pb-1">新增倉庫</h3>
    </div>
    <div class="modal-body">
        <fieldset class="fieldset">
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="label">倉庫編號</label>
                    <input type="text" name="code" class="input w-full bg-base-200"
                        value="{{ $data?->code ?? '自動產生' }}" readonly />
                </div>
                <div>
                    <label class="label">倉庫名稱</label>
                    <input type="text" name="name" class="input w-full" placeholder="請輸入倉庫名稱"
                        value="{{ $data?->name ?? '' }}" required />
                </div>

                <div>
                    <label class="label">負責人</label>
                    <input type="text" name="manager" class="input w-full" placeholder="請輸入負責人"
                        value="{{ $data?->manager ?? '' }}" />
                </div>
                <div class="col-span-3">
                    <label class="label">倉庫地址</label>
                    <input type="text" name="address" class="input w-full" placeholder="請輸入倉庫地址"
                        value="{{ $data?->address ?? '' }}" required />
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
