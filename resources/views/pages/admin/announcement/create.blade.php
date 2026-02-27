<form x-data="form()" method="dialog" autocomplete="off" @submit.prevent="submit">
    @if($isEdit)
        <input type="hidden" name="id" value="{{ $data->id ?? '' }}" />
    @endif
    <div class="modal-header">
        <h3 x-ref="title" class="text-lg pb-1.5">{{ $isEdit ? '編輯' : '新增' }}公告</h3>
    </div>
    <div class="modal-body">
        <fieldset class="fieldset white-disabled">
            <div class="grid grid-cols-12 gap-2 input9">
                <div class="col-span-12 red mb-2">
                    <span class="red ft14">※ 未設定期限的強制閱讀將會造成未來新人也必須閱讀該公告</span> 
                </div>
                <div class="col-span-12">
                    <div class="flex gap-3">
                        <label class="checkbox-wrapper flex-wrap">
                            <input type="checkbox" name="is_pinned" value="1" {{ $isEdit && $data->is_pinned == 1 ? 'checked' : '' }} />
                            <span class="text-sm">置頂</span>
                        </label>
                        <label class="checkbox-wrapper flex-wrap">
                            <input type="checkbox" name="is_forced_read" value="1" {{ $isEdit ? ($data->is_forced_read == 1 ? 'checked' : '') : 'checked' }} />
                            <span class="text-sm">強制閱讀</span>
                        </label>
                        @if(!$isEdit)
                        <label class="checkbox-wrapper flex-wrap">
                            <input type="checkbox" name="is_draft" value="1" />
                            <span class="text-sm">草稿</span>
                        </label>
                        @endif
                    </div>
                </div>
                <div class="col-span-12">
                    <label class="label">主旨<span class="red">*</span></label>
                    <input type="text" name="title" class="input w-full" placeholder="請勿打任何括號的標籤，例如【系統更新】【公告】，只需填寫純文字的主旨" value="{{ $isEdit ? $data->title ?? '' : '' }}" />
                </div>
                <div class="col-span-4">
                    <label class="label">類別<span class="red">*</span></label>
                    <select name="type_id" class="select input w-full">
                        <option value="">請選擇類別</option>
                        @foreach($types as $type)
                            <option value="{{ $type->id }}" {{ $isEdit && $data->type_id == $type->id ? 'selected' : '' }}>{{ $type->type_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-4">
                    <label class="label">開始時間</label>
                    <input type="text" name="start_at" class="datetimepicker input w-full" value="{{ $isEdit ? $data->start_at ?? '' : '' }}" placeholder="未輸入則不限制" />
                </div>
                <div class="col-span-4">
                    <label class="label">結束時間</label>
                    <input type="text" name="end_at" class="datetimepicker input w-full" value="{{ $isEdit ? $data->end_at ?? '' : '' }}" placeholder="未輸入則為永久" />
                </div>
                <div class="col-span-12">
                    <label class="label">內容</label>
                    <!-- <textarea name="content" class="input w-full py-2 resize-none whitespace-pre-wrap break-words" placeholder="請輸入內容"  rows="5" x-init="resize($el)" @input="resize($el)" x-effect="$nextTick(() => resize($el))">{{ $isEdit ? $data->content ?? '' : '' }}</textarea> -->
                    <div class="quill-wrapper">
                        <div class="quilleditor" data-target="content"></div>
                        <input type="hidden" name="content" id="content" value="{{ $isEdit ? ($data->content ?? '') : '' }}">
                    </div>
                </div>
                <div class="col-span-12">
                    <label class="label">附件 (限圖檔及PDF,會自動展開畫面)</label>
                    <div>
                        <input type="file" 
                            class="filepond" 
                            name="attachments[]"
                            data-filepond-required="true"
                            multiple
                            data-accepted-file-types="image/*,application/pdf"
                            data-max-files="5"
                            data-max-file-size="10MB"
                            data-files='@json($data->attachments ?? [])' >
                    </div>
                </div>
                <hr class="col-span-12 border-t border-gray-300 my-2" />
                <div class="col-span-12">
                    <label class="label">發布對象</label>
                    <div class="flex flex-col gap-2 mt-2">
                        <div class="flex gap-2">
                            <label class="checkbox-wrapper flex-wrap">
                                <input type="checkbox" name="target_all" x-model="isAll" value="0" />
                                <span class="text-sm">全體員工</span>
                            </label>
                        </div>
                        <div class="flex gap-2" x-show="!isAll" x-cloak>
                            <div class="flex items-center">
                                <span class="text-sm">角色</span>
                            </div>
                            <div class="flex-1">
                                <select name="target_roles[]" class="tomselect" x-ref="targetRoles" multiple>
                                    @foreach($roles as $role)
                                        <option value="{{ $role->id }}" {{ in_array($role->id, $data->selectedRoles ?? []) ? 'selected' : '' }}>{{ $role->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="flex gap-2" x-show="!isAll" x-cloak>
                            <div class="flex items-center">
                                <span class="text-sm">部門</span>
                            </div>
                            <div class="flex-1">
                                <select name="target_departs[]" class="tomselect" x-ref="targetDeparts" multiple>
                                    @foreach($departs as $depart)
                                        <option value="{{ $depart->dept_id }}" {{ in_array($depart->dept_id, $data->selectedDeparts ?? []) ? 'selected' : '' }}>{{ $depart->dept_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <hr class="col-span-12 border-t border-gray-300 my-2" />
                <div class="col-span-12">
                    <label class="label">排除對象</label>
                    <div class="flex flex-col gap-2 mt-2">
                        <div class="flex gap-2">
                            <div class="flex items-center">
                                <span class="text-sm">角色</span>
                            </div>
                            <div class="flex-1">
                                <select name="exclude_roles[]" class="tomselect" x-ref="excludeRoles" multiple>
                                    @foreach($roles as $role)
                                        <option value="{{ $role->id }}" {{ in_array($role->id, $data->excludedRoles ?? []) ? 'selected' : '' }}>{{ $role->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <div class="flex items-center">
                                <span class="text-sm">部門</span>
                            </div>
                            <div class="flex-1">
                                <select name="exclude_departs[]" class="tomselect" x-ref="excludeDeparts" multiple>
                                    @foreach($departs as $depart)
                                        <option value="{{ $depart->dept_id }}" {{ in_array($depart->dept_id, $data->excludedDeparts ?? []) ? 'selected' : '' }}>{{ $depart->dept_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </fieldset>
    </div>
    <div class="modal-footer gap-2">
        <button type="submit" class="btn btn-accent flex-1" x-ref="btn">{{ $isEdit ? '更新' : '新增' }}</button>
        @if($isEdit && $data->status==0)
        <button type="button" class="btn btn-purple flex-1">發布</button>
        @endif
    </div>
</form>
<script>
    window.$formData = @json($data ?? null);
</script>
