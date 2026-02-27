<form x-data="createForm()" method="dialog" autocomplete="off" @submit.prevent="submit">
    <input type="text" name="fid" value="{{ $data?->id ?? '' }}" hidden />
    <div class="modal-header">
        <h3 x-ref="title" class="text-lg pb-1">新增供應商</h3>
    </div>
    <div class="modal-body">
        <fieldset class="fieldset">
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="label">產品編號</label>
                    <input type="text" name="code" class="input w-full bg-base-200"
                        value="{{ $data?->code ?? '自動產生' }}" readonly />
                </div>
                <div>
                    <label class="label">產品名稱</label>
                    <input type="text" name="name" class="input w-full" placeholder="請輸入供應商名稱"
                        value="{{ $data?->name ?? '' }}" required />
                </div>
                <div>
                    <label class="label">類別</label>
                    <select name="category_id" id="category_id" class="tomselect">
                        <option value=""></option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}"
                                {{ $data?->category_id == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">單位</label>
                    <select name="unit_id" id="unit_id" class="tomselect">
                        <option value=""></option>
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}" {{ $data?->unit_id == $unit->id ? 'selected' : '' }}>
                                {{ $unit->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">成本</label>
                    <input type="text" name="cost" class="input w-full" placeholder="請輸入成本"
                        value="{{ $data?->cost ?? '' }}" />
                </div>
                <div>
                    <label class="label">售價</label>
                    <input type="text" name="price" class="input w-full" placeholder="請輸入售價"
                        value="{{ $data?->price ?? '' }}" />
                </div>
                <div>
                    <label class="label">最低庫存</label>
                    <input type="text" name="min_stock" class="input w-full" placeholder="請輸入最低庫存"
                        value="{{ $data?->min_stock ?? '' }}" />
                </div>
                <div>
                    <label class="label">最高庫存</label>
                    <input type="text" name="max_stock" class="input w-full" placeholder="請輸入最高庫存"
                        value="{{ $data?->max_stock ?? '' }}" />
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
