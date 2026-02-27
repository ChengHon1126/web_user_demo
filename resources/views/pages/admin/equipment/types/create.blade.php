<form x-data="form()" method="dialog" autocomplete="off" @submit.prevent="submit">
    @if($isEdit)
        <input type="hidden" name="id" value="{{ $data->id ?? '' }}" />
    @endif
    <div class="modal-header">
        <h3 x-ref="title" class="text-lg pb-1.5">{{ $isEdit ? '編輯設備類別' : '新增設備類別' }}</h3>
    </div>
    <div class="modal-body">
        <fieldset class="fieldset">
            <div>
                <label class="label">狀態</label>
                <select name="is_active" class="tomselect">
                    <option value="1" {{ $isEdit && ($data->is_active ?? 1) == 1 ? 'selected' : '' }}>啟用</option>
                    <option value="0" {{ $isEdit && ($data->is_active ?? 1) == 0 ? 'selected' : '' }}>停用</option>
                </select>
            </div>
            @if(!$isEdit)
                <div>
                    <label class="label">類別分類 <span class="text-error">*</span></label>
                    <select name="category" class="tomselect" required
                            @change="updateCodePreview($event.target.value)">
                        <option value="">請選擇類別分類</option>
                        @foreach($categories as $category)
                            <option value="{{ $category['value'] }}">
                                {{ $category['label'] }} ({{ $category['prefix'] }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label">
                        設備代碼
                        <span class="loading loading-spinner loading-xs" x-show="isLoadingCode"></span>
                    </label>
                    <div class="flex items-center gap-2">
                        <input type="text" name="code"
                               x-model="codePreview"
                               class="input w-full input-gray pointer-events-none"
                               readonly tabindex="-1"
                               placeholder="請先選擇類別分類，系統將自動產生" />
                    </div>
                </div>
            @else
                <div>
                    <label class="label">類別代碼</label>
                    <span class="text-xs text-red-600/60">無法修改</span>
                    <input type="text" name="code" class="input w-full input-gray pointer-events-none"
                           value="{{ $data->code ?? '' }}" readonly tabindex="-1"/>
                </div>
                <div>
                    <input type="hidden" name="category" value="{{ $data->category }}">
                    <label class="label">類別分類</label>
                    <span class="text-xs text-red-600/60">無法修改</span>
                    <select name="category" class="tomselect input-gray pointer-events-none" disabled>
                        <option value="">請選擇類別分類</option>
                        @foreach($categories as $category)
                            <option value="{{ $category['value'] }}"
                                {{ ($data->category ?? '') == $category['value'] ? 'selected' : '' }}>
                                {{ $category['label'] }} ({{ $category['prefix'] }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label class="label">類別名稱 <span class="text-error">*</span></label>
                <input type="text" name="name" class="input w-full"
                       value="{{ $isEdit ? $data->name ?? '' : '' }}"
                       placeholder="請輸入類別名稱 (例如: 筆記型電腦)"
                       required />
            </div>
            <div>
                <label class="label">類型說明</label>
                <textarea name="description" class="textarea w-full" rows="3"
                          placeholder="請輸入類型說明">{{ $isEdit ? $data->description ?? '' : '' }}</textarea>
            </div>
        </fieldset>
    </div>
    <div class="modal-footer">
        <button type="submit" class="btn btn-accent flex-1" x-ref="btn">送出</button>
    </div>
</form>
