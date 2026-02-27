<form x-data="createUserForm()" method="dialog" autocomplete="off" @submit.prevent="submit">
    <div class="modal-header">
        <h3 x-ref="title" class="text-lg pb-1">新增帳號</h3>
    </div>
    <div class="modal-body">
        {{-- <dl class="text-sm space-y-1 mb-2">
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
        </dl> --}}
        <fieldset class="fieldset">
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="label">帳號(工號)<sapn class='text-red-500'>*</sapn></label>
                    <input type="text" name="account_id" class="input w-full" placeholder="請輸入工號"
                        value="{{ $data?->person_id ?? '' }}" required />
                </div>
                <div>
                    <label class="label">姓名<sapn class='text-red-500'>*</sapn></label>
                    <input type="text" name="name" class="input w-full" placeholder="請輸入姓名"
                        value="{{ $data?->person_name ?? '' }}" required />
                </div>
                <div>
                    <label class="label">信箱<sapn class='text-red-500'>*</sapn></label>
                    <input type="text" name="email" class="input w-full" placeholder="請輸入信箱"
                        value="{{ $data?->email ?? '' }}" required />
                </div>
                <div>
                    <label class="label">部門<sapn class='text-red-500'>*</sapn></label>
                    <select name="dept_id" class="tomselect" required>
                        <option value=""></option>
                        @foreach ($depart as $dept_id => $dept_name)
                            <option value="{{ $dept_id }}">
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
                            <option value="{{ $post_id }}">
                                {{ $post_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">電話<sapn class='text-red-500'>*</sapn></label>
                    <input type="text" name="phone" class="input w-full" placeholder="請輸入電話" required />
                </div>
                <div>
                    <label class="label">到職日期<sapn class='text-red-500'>*</sapn></label>
                    <input type="date" name="induction_date" class="input w-full" required />
                </div>
                <div>
                    <label class="label">出生日期</label>
                    <input type="date" name="birthday" class="input w-full" />
                </div>
                <div>
                    <label class="label">性別</label>
                    <select name="sex" class="tomselect">
                        <option value=""></option>
                        <option value="0">男</option>
                        <option value="1">女</option>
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
                {{-- <div>
                    <label class="label">角色權限</label>
                    <select name="roles[]" class="tomselect" multiple>
                        @foreach ($roles as $roleOption)
                            <option value="{{ $roleOption->id }}">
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
                            <option value="{{ $area_no }}">
                                {{ $area_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">地區權限 (可以看到的資料)</label>
                    <select name="areas[]" class="tomselect" multiple>
                        @foreach ($areas as $area_no => $area_name)
                            <option value="{{ $area_no }}">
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
                            <option value="{{ $userOption->id }}">
                                {{ $userOption->name }}({{ $userOption->account_id }})
                            </option>
                        @endforeach
                    </select>
                </div> --}}
            </div>
            {{-- <div class="flex flex-wrap items-center mt-1 mb-1 gap-x-4 gap-y-2">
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
            </div> --}}
            {{-- <div>
                <label class="label">{{ $isEdit ? '更改密碼' : '設定密碼' }}</label>
                <input type="text" name="password" class="input w-full" placeholder="{{ $isEdit ? '不更改則留空白' : '' }}"
                    value="{{ $isEdit ? '' : preg_replace('/[.\-]/', '', explode('@', $data->email)[0] ?? '') }}"
                    {{ $isEdit ? '' : 'required' }} />
            </div> --}}
        </fieldset>
    </div>
    <div class="modal-footer">
        <button type="submit" class="btn btn-accent flex-1" x-ref="btn">{{ $isEdit ? '儲存' : '新增' }}</button>
    </div>
</form>
