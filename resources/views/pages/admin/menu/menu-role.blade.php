<form x-data="role()" method="dialog" autocomplete="off" @submit.prevent="submit">
    <input type="hidden" name="id" value="{{ $id }}">
    <div class="modal-header">
        <h3 class="text-lg pb-1.5">編輯角色</h3>
    </div>
    <div class="modal-body">
        <h3 class="text-base mb-2">選單：<span class="blue">{{ $menuSub->sub_name }}</span></h3>
        <fieldset class="fieldset">
            @foreach($actionsLabel as $action=>$label)
            <div class="mb-1">
                <div class="flex items-center justify-between">
                    <label class="label">
                        {{$label}}
                        <span class="text-xs text-primary" x-text="'(' + selectedCounts['{{$action}}'] + '個)'"></span>
                    </label>
                    <div>
                        <button type="button" class="btn btn-xs" @click="copyFrom('{{$action}}')">複製</button>
                        <button type="button" class="btn btn-xs" @click="pasteTo('{{$action}}')" x-show="copiedIds.length > 0">貼上</button>                 
                    </div>
                </div>
                <select name="roles[{{$action}}][]" class="tomselect" multiple x-ref="{{$action}}Select">
                    @foreach($roles as $roleOption)
                        <option value="{{ $roleOption->id }}"
                            @if(in_array($roleOption->id, $permissions[$action] ?? [])) selected @endif>
                            {{ $roleOption->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            @endforeach
        </fieldset>
    </div>
    <div class="modal-footer">
        <button type="submit" class="btn btn-accent flex-1" x-ref="btn">儲存</button>
    </div>
</form>