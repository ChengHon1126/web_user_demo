<form x-data="form()" method="dialog" autocomplete="off" @submit.prevent="submit">
    <div class="modal-header">
        <h3 x-ref="title" class="text-lg pb-1.5">{{ $isEdit ? '編輯角色' : '新增角色' }}</h3>
    </div>
    <div class="modal-body">
        <fieldset class="fieldset">
            <div>
                <label class="label">角色</label>
                <input type="text" name="name" class="input w-full"
                       value="{{ $isEdit ? $data->name : '' }}" />
            </div>
            @if($isEdit)
                <input type="hidden" name="id" value="{{ $data->id }}">
            @endif
        </fieldset>
    </div>
    <div class="modal-footer">
        <button type="submit" class="btn btn-accent flex-1" x-ref="btn">{{ $isEdit ? '儲存' : '新增' }}</button>
    </div>
</form>