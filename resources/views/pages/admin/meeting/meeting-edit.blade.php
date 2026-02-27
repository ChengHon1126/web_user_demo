<form x-data="form()" method="dialog" autocomplete="off" @submit.prevent="submit">
    @if($isEdit)
        <input type="hidden" name="id" value="{{ $data->id ?? '' }}" />
    @endif
    <div class="modal-header">
        <h3 x-ref="title" class="text-lg pb-1.5">{{ $isEdit ? '編輯連結' : '新增連結' }}</h3>
    </div>
    <div class="modal-body">
        <fieldset class="fieldset">
            <div>
                <label class="label">會議名稱</label>
                <input type="text" name="meeting_name" class="input w-full" value="{{ $isEdit ? $data->meeting_name ?? '' : '' }}" placeholder="請輸入會議名稱" />
            </div>
            <div>
                <label class="label">會議連結</label>
                <textarea name="meeting_link" class="input w-full py-2 resize-none whitespace-pre-wrap break-words" rows="3" x-init="resize($el)" @input="resize($el)">{{ $isEdit ? $data->meeting_link ?? '' : '' }}</textarea>
            </div>
            <div>
                <label class="label">備註</label>
                <textarea name="remark" class="input w-full py-2 resize-none whitespace-pre-wrap break-words" rows="3" x-init="resize($el)" @input="resize($el)">{{ $isEdit ? $data->remark ?? '' : '' }}</textarea>
            </div>
            <div>
                <label class="label">類型</label>
                <select name="meeting_type" class="tomselect">
                    <option value="1" {{ $isEdit && $data->meeting_type == 1 ? 'selected' : '' }}>例會</option>
                    <option value="2" {{ $isEdit && $data->meeting_type == 2 ? 'selected' : '' }}>專案會議</option>
                    <option value="3" {{ $isEdit && $data->meeting_type == 3 ? 'selected' : '' }}>臨時會議</option>
                    <option value="4" {{ $isEdit && $data->meeting_type == 4 ? 'selected' : '' }}>其他</option>
                </select>
            </div>
            <div>
                <label class="label">星期</label>
                <select name="weekday" class="tomselect">
                    <option value="0">無</option>
                    <option value="1" {{ $isEdit && $data->weekday == 1 ? 'selected' : '' }}>週一</option>
                    <option value="2" {{ $isEdit && $data->weekday == 2 ? 'selected' : '' }}>週二</option>
                    <option value="3" {{ $isEdit && $data->weekday == 3 ? 'selected' : '' }}>週三</option>
                    <option value="4" {{ $isEdit && $data->weekday == 4 ? 'selected' : '' }}>週四</option>
                    <option value="5" {{ $isEdit && $data->weekday == 5 ? 'selected' : '' }}>週五</option>
                    <option value="6" {{ $isEdit && $data->weekday == 6 ? 'selected' : '' }}>週六</option>
                    <option value="7" {{ $isEdit && $data->weekday == 7 ? 'selected' : '' }}>週日</option>
                </select>
            </div>
        </fieldset>
    </div>
    <div class="modal-footer">
        <button type="submit" class="btn btn-accent flex-1" x-ref="btn">{{ $isEdit ? '儲存' : '新增' }}</button>
    </div>
</form>