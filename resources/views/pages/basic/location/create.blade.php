<form x-data="createForm()" method="dialog" autocomplete="off" @submit.prevent="submit">
    <input type="text" name="fid" value="{{ $data?->id ?? '' }}" hidden />
    <div class="modal-header">
        <h3 x-ref="title" class="text-lg pb-1">新增品牌</h3>
    </div>
    <div class="modal-body">
        <fieldset class="fieldset">
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="label">倉別</label>
                    <select name="warehouse_id" class="tomselect">
                        <option value=""></option>
                        @foreach ($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}"
                                {{ $data?->warehouse_id == $warehouse->id ? 'selected' : '' }}>
                                {{ $warehouse->id . ' - ' . $warehouse->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">儲位代號</label>
                    <input type="text" name="code" class="input w-full" placeholder="請輸入儲位代號"
                        value="{{ $data?->code ?? '' }}" required />
                </div>
                <div>
                    <label class="label">儲位名稱</label>
                    <input type="text" name="name" class="input w-full" placeholder="請輸入儲位名稱"
                        value="{{ $data?->name ?? '' }}" required />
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
