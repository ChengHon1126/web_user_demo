<form x-data="permissionForm()" method="dialog" autocomplete="off" @submit.prevent="submit">
    <input type="hidden" name="id" value="{{ $role->id }}">
    <div class="modal-header">
        <h3 class="text-lg">角色權限設定</h3>
    </div>
    <div class="modal-body">
        <h3 class="text-base mb-2">角色：<span class="blue">{{ $role->name }}</span></h3>
        <div class="grid grid-cols-2 gap-6">
            <fieldset class="fieldset">
                <legend class="text-base">選單權限</legend>
                <div class="overflow-x-auto rounded-box border border-base-content/5 bg-base-200">
                    <table class="table table-xs text-base-content">
                        <thead>
                            <tr class="bg-base-200">
                                <th class="w-2/10">主選單</th>
                                <th class="">子選單</th>
                                <th class="w-1/20 text-center">查看</th>
                                <th class="w-1/20 text-center">新增</th>
                                <th class="w-1/20 text-center">修改</th>
                                <th class="w-1/20 text-center">刪除</th>
                                <th class="w-1/20 text-center">看全部地區</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($menus as $menu)
                                @if($menu->menuSubs->count() > 0)
                                    @foreach($menu->menuSubs as $index => $subMenu)
                                        <tr>
                                            @if($index === 0)
                                                <td class="text-sm" rowspan="{{ $menu->menuSubs->count() }}">{{ $menu->menu_name }}</td>
                                            @endif
                                            <td class="text-sm">{{ $subMenu->sub_name }}</td>
                                            @foreach($actions as $action)
                                                <td class="text-center">
                                                    <label class="checkbox-wrapper">
                                                        <input type="checkbox" 
                                                               name="permissions[]" 
                                                               value="menu.{{ $subMenu->id }}.{{ $action }}"
                                                               {{ in_array('menu.' . $subMenu->id . '.' . $action, $hasPermissions) ? 'checked' : '' }} />
                                                    </label>
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td class="text-sm">{{ $menu->menu_name }}</td>
                                        <td class="text-sm">-</td>
                                        @foreach($actions as $action)
                                            <td class="text-center">
                                                <label class="checkbox-wrapper">
                                                    <input type="checkbox" 
                                                           name="permissions[]" 
                                                           value="{{ $menu->menu_path }}.{{ $subMenu->sub_path }}.{{ $action }}"
                                                           {{ in_array($menu->menu_path . '.' . $subMenu->sub_path . '.' . $action, $hasPermissions) ? 'checked' : '' }} />
                                                </label>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </fieldset>

            <fieldset class="fieldset">
                <legend class="text-base">功能權限</legend>
                <div class="overflow-x-auto rounded-box border border-base-content/5 bg-base-200 flex flex-col flex-wrap gap-x-4 gap-y-2 p-3">
                    @foreach($functions as $val)
                    <div class="flex items-center">
                        <label class="checkbox-wrapper">
                            <input type="checkbox" name="permissions[]" 
                                                   value="{{ $val->name }}"
                                                   {{ in_array($val->name, $hasPermissions) ? 'checked' : '' }}/>
                            <span class="text-sm">{{ $val->description }}</span>
                        </label>
                    </div>
                    @endforeach
                </div>
            </fieldset>
        </div>
    </div>
    <div class="modal-footer">
        <button type="submit" class="btn btn-accent flex-1" x-ref="btn">儲存</button>
    </div>
</form>