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
        <fieldset class="fieldset">
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="label">帳號(工號)<sapn class='text-red-500'>*</sapn></label>
                    <input type="text" name="account_id" class="input w-full" placeholder="請輸入工號"
                        value="{{ $user?->account_id ?? '' }}" required disabled />
                </div>
                <div>
                    <label class="label">姓名<sapn class='text-red-500'>*</sapn></label>
                    <input type="text" name="name" class="input w-full" placeholder="請輸入姓名"
                        value="{{ $user?->name ?? '' }}" required />
                </div>
                <div>
                    <label class="label">信箱<sapn class='text-red-500'>*</sapn></label>
                    <input type="text" name="email" class="input w-full" placeholder="請輸入信箱"
                        value="{{ $user?->email ?? '' }}" required />
                </div>
                <div>
                    <label class="label">部門<sapn class='text-red-500'>*</sapn></label>
                    <select name="dept_id" class="tomselect" required>
                        <option value=""></option>
                        @foreach ($depart as $dept_id => $dept_name)
                            <option value="{{ $dept_id }}" @if ($isEdit && $dept_id == $data->dept_id) selected @endif>
                                {{ $dept_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">職稱<sapn class='text-red-500'>*</sapn></label>
                    <select name="post_id" class="tomselect" required>
                        <option value=""></option>
                        @foreach ($post as $post_id => $post_name)
                            <option value="{{ $post_id }}" @if ($isEdit && $post_id == $data->post_id) selected @endif>
                                {{ $post_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">電話<sapn class='text-red-500'>*</sapn></label>
                    <input type="text" name="phone" class="input w-full" placeholder="請輸入電話" required
                        x-model="{{ $data?->phone ?? '' }}" />
                </div>
                <div>
                    <label class="label">到職日期
                        <sapn class='text-red-500'>*</sapn>
                    </label>
                    {{-- <input type="date" name="induction_date" x-model="{{ $data?->induction_date ?? '' }}"
                        class="input w-full" required /> --}}

                    <input type="date" name="induction_date" value="{{ $data?->induction_date ?? '' }}"
                        class="input w-full" required />
                </div>
                <div>
                    <label class="label">出生日期</label>
                    <input type="date" name="birthday" class="input w-full"
                        x-model="{{ $data?->birthday ?? '' }}" />
                </div>
                <div>
                    <label class="label">性別</label>
                    <select name="sex" class="tomselect">
                        <option value=""></option>
                        <option value="0" @if ($isEdit && $data->sex == 0) selected @endif>男</option>
                        <option value="1" @if ($isEdit && $data->sex == 1) selected @endif>女</option>
                    </select>
                </div>
                <div>
                    <label class="label">婚姻狀況</label>
                    <select name="married_status" class="tomselect">
                        <option value=""></option>
                        <option value="0">未婚</option>
                        <option value="1">已婚</option>
                    </select>
                </div>
            </div>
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
                    value="{{ $isEdit ? $data->dimission_date : '' }}" />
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
                <input type="text" name="password" class="input w-full"
                    placeholder="{{ $isEdit ? '不更改則留空白' : '' }}"
                    value="{{ $isEdit ? '' : preg_replace('/[.\-]/', '', explode('@', $data->email)[0] ?? '') }}"
                    {{ $isEdit ? '' : 'required' }} />
            </div>
        </fieldset>
    </div>
    <div class="modal-footer">
        <button type="submit" class="btn btn-accent flex-1" x-ref="btn">{{ $isEdit ? '儲存' : '新增' }}</button>
    </div>
</form>
