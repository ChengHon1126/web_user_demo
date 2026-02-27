<form x-data="detailForm()" method="dialog" autocomplete="off" @submit.prevent="submit">
    <input type="hidden" name="equipment_id" value="{{ $equipment->id }}" />
    <div class="modal-header">
        <h3 x-ref="title" class="text-lg pb-1.5">{{ $isEdit ? '領用設備' : '歸還設備' }}</h3>
    </div>
    <div class="modal-body">
        <fieldset class="fieldset">
            <div>
                <label class="label">設備<span class="red">*</span></label>
                <input type="text" class="input w-full input-gray pointer-events-none"
                       value="{{ $equipment->general_no }} - {{ $equipment->brand }} {{ $equipment->model }}" readonly tabindex="-1" />
            </div>
            <div>
                <label class="label">領用人<span class="red">*</span></label>
                <select name="assigned_by" class="tomselect">
                    <option value="">請選擇使用者</option>{{ $operator }}
                    @foreach ($users as $userId => $user)
                        <option value="{{ $user['id'] }}" {{ $user['id'] == $operator ? 'selected' : '' }}>{{ $user['name'] }}({{ $user['account_id'] }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">使用者<span class="red">*</span></label>
                <select name="user_id" class="tomselect">
                    <option value="">請選擇使用者</option>
                    @foreach ($users as $userId => $user)
                        <option value="{{ $user['id'] }}">{{ $user['name'] }}({{ $user['account_id'] }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">領用日期<span class="red">*</span></label>
                <input type="text" name="assigned_at" class="input w-full input-gray pointer-events-none" value="{{ date('Y-m-d') }}" tabindex="-1" />
            </div>
            <div>
                <label class="label">領用備註</label>
                <textarea name="assignment_remarks" class="textarea w-full" rows="2"
                          placeholder="其他補充說明">{{ $isEdit ? $data->assignment_remarks ?? '' : '' }}</textarea>
            </div>

            @if($isEdit && $data->status === 'returned')
                <!-- 收回日期 (編輯時且已歸還才顯示) -->
                <div class="field">
                    <label>收回日期</label>
                    <input type="date" name="returned_at"
                           value="{{ $data->returned_at?->format('Y-m-d') }}">
                </div>

                <!-- 收回備註 -->
                <div class="field">
                    <label>收回備註</label>
                    <textarea name="return_remarks" rows="3"
                              placeholder="請輸入收回備註">{{ $data->return_remarks }}</textarea>
                </div>
            @endif

        </fieldset>
    </div>
    <div class="modal-footer">
        <button type="submit" class="btn btn-accent flex-1" x-ref="btn">送出</button>
    </div>
</form>
