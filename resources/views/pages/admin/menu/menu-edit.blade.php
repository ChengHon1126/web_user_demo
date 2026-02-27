<form x-data="form()" method="dialog" autocomplete="off" @submit.prevent="submit">
    @if($isEdit)
        <input type="hidden" name="id" value="{{ $data->id }}">
    @endif
    <div class="modal-header">
        <h3 class="text-lg pb-1.5">{{ $isEdit ? '編輯選單' : '新增選單' }}</h3>
    </div>
    <div class="modal-body">
        <fieldset class="fieldset">
            <div>
                <label class="label">父層</label>
                <select name="parent" class="tomselect" x-model="parentValue" @if($isEdit && !$data->parent_id) disabled @endif>
                    @if(!$isEdit || ($isEdit && !$data->parent_id))
                    <option value="-1" @if($isEdit && !$data->parent_id) selected @endif>
                        無（最上層）
                    </option>
                    @endif
                    @foreach($menus as $menuOption)
                        <option value="{{ $menuOption->menu_id }}"
                            @if($isEdit && $data->parent_id == $menuOption->menu_id) selected @endif>
                            {{ $menuOption->menu_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">選單名稱</label>
                <input type="text" name="name" class="input w-full"
                       value="{{ $isEdit ? $data->name : '' }}" />
            </div>
            <div>
                <label class="label">路徑</label>
                <input type="text" name="path" class="input w-full"
                       value="{{ $isEdit ? $data->path : '' }}" />
            </div>
            <div>
                <label class="label">順序</label>
                <input type="number" name="seq" class="input w-full" min="1"
                       value="{{ $isEdit ? $data->seq : '' }}" />
            </div>
            <div x-show="parentValue != '-1'">
                <label class="label">目前維護人</label>
                <select name="maintainer" class="tomselect">
                    <option value=" ">無</option>
                    @foreach($users as $user)
                        <option value="{{ $user->person_id }}"
                            @if($isEdit && $data->maintainer_id == $user->person_id) selected @endif>
                            {{ $user->person_name }}({{ $user->person_id }})
                        </option>
                    @endforeach
                </select>
            </div>
        </fieldset>
    </div>
    <div class="modal-footer">
        <button type="submit" class="btn btn-accent flex-1" x-ref="btn">{{ $isEdit ? '儲存' : '新增' }}</button>
    </div>
</form>