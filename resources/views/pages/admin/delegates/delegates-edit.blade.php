<form x-data='form("{{ $scopeType }}", {{ Js::from($permissionNames) }})' method="dialog" autocomplete="off" @submit.prevent="submit">
    @if($isEdit)
        <input type="hidden" name="id" value="{{ $data->id ?? '' }}" />
    @endif
    <div class="modal-header">
        <h3 x-ref="title" class="text-lg pb-1.5">{{ $isEdit ? '編輯代理' : '新增代理' }}</h3>
    </div>
    <div class="modal-body">
        <fieldset class="fieldset">
            <div>
                <label class="label">被代理人<span class="text-red-500">*</span></label>
                <select name="original_user_id" class="tomselect">
                    <option value="">請選擇被代理人</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}"
                            {{ $isEdit && $data->original_user_id == $user->id ? 'selected' : '' }}>
                            {{ $user->name }}({{ $user->account_id }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label">代理人<span class="text-red-500">*</span></label>
                <select name="delegate_user_id" class="tomselect">
                    <option value="">請選擇代理人</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}"
                            {{ $isEdit && $data->delegate_user_id == $user->id ? 'selected' : '' }}>
                            {{ $user->name }}({{ $user->account_id }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label">代理開始日期<span class="text-red-500">*</span></label>
                <input type="date" name="start_date" class="input txt datepicker w-full"
                       value="{{ $isEdit ? ($data->start_date ? $data->start_date->format('Y-m-d') : '') : today()->format('Y-m-d') }}" />
            </div>

            <div>
                <label class="label">代理結束日期<span class="blue">留空就是永久</span></label>
                <input type="date" name="end_date" class="input txt datepicker w-full"
                       value="{{ $isEdit ? ($data->end_date ? $data->end_date->format('Y-m-d') : '') : '' }}" />
            </div>
            <!-- 代理範圍設定 -->
            <div>
                <label class="label">代理範圍<span class="text-red-500">*</span></label>
                <div class="flex flex-wrap items-center mt-1 mb-1 gap-2">
                    <label class="flex items-center space-x-1">
                        <input type="radio" name="scope_type" value="all"
                               x-model="scopeType"
                               class="radio w-[20px] h-[20px]" />
                        <span class="text-sm">全權代理</span>
                    </label>

                    <label class="flex items-center space-x-1">
                        <input type="radio" name="scope_type" value="menu_sub"
                               x-model="scopeType"
                               class="radio w-[20px] h-[20px]" />
                        <span class="text-sm">指定選單</span>
                    </label>

                    <label class="flex items-center space-x-1">
                        <input type="radio" name="scope_type" value="permission"
                               x-model="scopeType"
                               class="radio w-[20px] h-[20px]" />
                        <span class="text-sm">指定權限</span>
                    </label>

                    <label class="flex items-center space-x-1">
                        <input type="radio" name="scope_type" value="department"
                               x-model="scopeType"
                               class="radio w-[20px] h-[20px]" />
                        <span class="text-sm">部門主管</span>
                    </label>
                </div>
            </div>

            <!-- 功能選擇區域 -->
            <div x-show="scopeType === 'menu_sub'">
                <label class="label">選擇選單<span class="text-red-500">*</span></label>
                <select name="menu_sub_ids[]" class="tomselect" multiple>
                    @foreach($menus as $menu)
                        <optgroup label="{{ $menu->menu_name }}">
                            @foreach($menu->menuSubs as $menuSub)
                                <option value="{{ $menuSub->id }}"
                                    {{ $isEdit && $data->scopes && $data->scopes->where('scope_type', 'menu_sub')->where('menu_sub_id', $menuSub->id)->count() > 0 ? 'selected' : '' }}>
                                    {{ $menuSub->sub_name }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>

            <!-- 權限輸入區域 -->
            <div x-show="scopeType === 'permission'">
                <label class="label">輸入權限名稱<span class="text-red-500">*</span></label>
                <div class="space-y-1">
                    <template x-for="(permission, index) in permissions" :key="index">
                        <div class="flex items-center space-x-2">
                            <input type="text"
                                   :name="`permission_names[${index}]`"
                                   x-model="permission.name"
                                   placeholder="例：menu.1001.view"
                                   class="input w-full" />
                            <button type="button"
                                    @click="removePermission(index)"
                                    class="btn btn-sm btn-error">
                                刪除
                            </button>
                        </div>
                    </template>
                    <button type="button"
                            @click="addPermission()"
                            class="btn btn-sm btn-primary rounded-full">
                        + 新增欄位
                    </button>
                </div>
            </div>

            <!-- 部門主管選擇區域 -->
            <div x-show="scopeType === 'department'">
                <label class="label">選擇部門<span class="text-red-500">*</span><span class="blue">被代理人需是該部門主管才會生效</span></label>
                <select name="department_ids[]" class="tomselect" multiple>
                    @foreach($departments as $department)
                        <option value="{{ $department->dept_id }}"
                            {{ $isEdit && $data->scopes && $data->scopes->where('scope_type', 'department')->where('department_id', $department->dept_id)->count() > 0 ? 'selected' : '' }}>
                            {{ $department->dept_name }} ({{ $department->dept_id }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label">代理原因<span class="text-red-500">*</span></label>
                <textarea name="reason" class="input w-full py-2 resize-none whitespace-pre-wrap break-words"
                          rows="3" placeholder="請填寫代理原因"
                          x-init="resize($el)" @input="resize($el)">{{ $isEdit ? ($data->reason ?? '') : '' }}</textarea>
            </div>
        </fieldset>
    </div>

    <div class="modal-footer">
        <button type="submit" class="btn btn-accent flex-1" x-ref="btn">{{ $isEdit ? '儲存' : '新增' }}</button>
    </div>
</form>
