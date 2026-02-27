<form x-data="form()" method="dialog" autocomplete="off" @submit.prevent="submit">
    @if ($isEdit)
        <input type="hidden" name="id" value="{{ $user->account_id }}">
    @else
        <input type="hidden" name="account_id" value="{{ $data->person_id }}">
    @endif
    <div class="modal-header">
        <h3 x-ref="title" class="text-lg pb-1">{{ $isEdit ? '編輯帳號' : '新增帳號' }}</h3>
    </div>
    <div class="modal-body">
        <dl class="text-sm space-y-1 mb-2">
            <div class="flex items-center">
                <dt class="text-[#777] text-xs">帳號(工號)：</dt>
                <dd><span>{{ $data?->person_name }}({{ $data?->person_id }})</span></dd>
            </div>
            <div class="flex items-center">
                <dt class="text-[#777] text-xs">信箱：</dt>
                <dd><span>{{ $data?->email ?? '' }}</span></dd>
            </div>
            <div class="flex items-center">
                <dt class="text-[#777] text-xs">T8建立人員(時間)：</dt>
                <dd><span>{{ $data?->created_by ?: '無記錄' }}({{ $data?->created_at ? date('Y-m-d H:i', strtotime($data?->created_at)) : '無記錄' }})</span>
                </dd>
            </div>
            <div class="flex items-center">
                <dt class="text-[#777] text-xs">T8最後更新人員(時間)：</dt>
                <dd><span>{{ $data?->updated_by ?: '無記錄' }}({{ $data?->updated_at ? date('Y-m-d H:i', strtotime($data?->updated_at)) : '無記錄' }})</span>
                </dd>
            </div>
        </dl>
        <fieldset class="fieldset">
            <div>
                <label class="label">角色權限</label>
                <select name="roles[]" class="tomselect" multiple>
                    @foreach ($roles as $roleOption)
                        <option value="{{ $roleOption->id }}" @if ($isEdit && in_array($roleOption->name, $userRoles)) selected @endif>
                            {{ $roleOption->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">所屬地區</label>
                <select name="area_no" class="tomselect">
                    <option value="">無</option>
                    @foreach ($areas as $area_no => $area_name)
                        <option value="{{ $area_no }}" @if ($isEdit && $area_no == $user->area_no) selected @endif>
                            {{ $area_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">地區權限 (可以看到的資料)</label>
                <select name="areas[]" class="tomselect" multiple>
                    @foreach ($areas as $area_no => $area_name)
                        <option value="{{ $area_no }}" @if ($isEdit && in_array($area_no, $userAreas)) selected @endif>
                            {{ $area_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">直屬上司</label>
                <select name="leader_id" class="tomselect">
                    <option value="">無</option>
                    @foreach ($users as $userOption)
                        <option value="{{ $userOption->id }}" @if ($isEdit && $userOption->id === $user->leader_id) selected @endif>
                            {{ $userOption->name }}({{ $userOption->account_id }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">離職日期</label>
                <input type="date" name="dimission_date" class="input w-full"
                    value="{{ $isEdit ? $dimission_date : '' }}" />
            </div>
            <div class="flex flex-wrap items-center mt-1 mb-1 gap-x-4 gap-y-2">
                <label class="checkbox-wrapper">
                    <input type="checkbox" name="is_sales" value="1"
                        @if ($isEdit && $user->is_sales) checked @endif>
                    <span class="text-sm">營業人員</span>
                </label>
                <label class="checkbox-wrapper">
                    <input type="checkbox" name="is_warehouse" value="1"
                        @if ($isEdit && $user->is_warehouse) checked @endif>
                    <span class="text-sm">工勘人員</span>
                </label>
                <label class="checkbox-wrapper">
                    <input type="checkbox" name="is_surveyor" value="1"
                        @if ($isEdit && $user->is_surveyor) checked @endif>
                    <span class="text-sm">工事組長</span>
                </label>
                <label class="checkbox-wrapper">
                    <input type="checkbox" name="is_maintenance" value="1"
                        @if ($isEdit && $user->is_maintenance) checked @endif>
                    <span class="text-sm">維保人員</span>
                </label>
            </div>
            <div>
                <label class="label">{{ $isEdit ? '更改密碼' : '設定密碼' }}</label>
                <input type="text" name="password" class="input w-full" placeholder="{{ $isEdit ? '不更改則留空白' : '' }}"
                    value="{{ $isEdit ? '' : preg_replace('/[.\-]/', '', explode('@', $data->email)[0] ?? '') }}"
                    {{ $isEdit ? '' : 'required' }} />
            </div>
        </fieldset>
    </div>
    <div class="modal-footer">
        <button type="submit" class="btn btn-accent flex-1" x-ref="btn">{{ $isEdit ? '儲存' : '新增' }}</button>
    </div>
</form>
