<form x-data="createSupplierForm()" method="dialog" autocomplete="off" @submit.prevent="submit">
    <input type="text" name="fid" value="{{ $data?->id ?? '' }}" hidden />
    <div class="modal-header">
        <h3 x-ref="title" class="text-lg pb-1">新增供應商</h3>
    </div>
    <div class="modal-body">
        <fieldset class="fieldset">
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="label">供應商編號</label>
                    <input type="text" name="code" class="input w-full bg-base-200"
                        value="{{ $data?->code ?? '自動產生' }}" readonly />
                </div>
                <div>
                    <label class="label">供應商名稱</label>
                    <input type="text" name="name" class="input w-full" placeholder="請輸入供應商名稱"
                        value="{{ $data?->name ?? '' }}" required />
                </div>
                <div>
                    <label class="label">聯絡人</label>
                    <input type="text" name="contact" class="input w-full" placeholder="請輸入聯絡人"
                        value="{{ $data?->contact ?? '' }}" required />
                </div>
                <div>
                    <label class="label">信箱</label>
                    <input type="email" name="email" class="input w-full" placeholder="請輸入信箱"
                        value="{{ $data?->email ?? '' }}" />
                </div>
                <div>
                    <label class="label">電話</label>
                    <input type="text" name="phone" class="input w-full" placeholder="請輸入電話"
                        value="{{ $data?->phone ?? '' }}" />
                </div>
                <div class="col-span-3">
                    <label class="label">地址</label>
                    <input type="text" name="address" class="input w-full" placeholder="請輸入地址"
                        value="{{ $data?->address ?? '' }}" />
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
