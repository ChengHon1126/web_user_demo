<x-approval-form :allData="$allData">
    <div class="grid grid-cols-12 md:grid-cols-12 gap-2">
        <input type="hidden" name="contract_no" :value="mainData.contract_no" :disabled="!isCreate" />
        <input type="hidden" name="area_no" :value="mainData.area_no" :disabled="!isCreate" />
        <input type="hidden" name="dept_id" :value="mainData.creator_dept" :disabled="!isCreate" />
        <div class="col-span-12 mb-2">
            <span class="red ft14">※ 未設定期限的強制閱讀將會造成未來新人也必須閱讀該公告</span> 
        </div>
        <div class="flex gap-3 col-span-12 md:col-span-12">
            <!--強制閱讀-->
            <x-approval.checkbox field="is_forced_read" text="強制閱讀" disabled="!isStart" />
        </div>
        <!--主旨-->
        <x-approval.input c="6" m="12" field="title" label="主旨" disabled="!isStart" required placeholder="請勿打任何括號的標籤，例如【系統更新】【公告】，只需填寫純文字的主旨"/>
        <!--類別-->
        <x-approval.select c="12" m="4" field="type_id" label="類別" disabled="!isStart" required>
            <option value="">請選擇類別</option>
            @foreach ($allData['options']['types'] as $type)
                <option value="{{ $type->id }}">{{ $type->type_name }}</option>
            @endforeach
        </x-approval.select>
        <!--開始時間-->
        <x-approval.input c="6" m="4" field="start_at" label="開始時間" class="datetimepicker" disabled="!isStart" placeholder="未輸入則不限制" />
        <!--結束時間-->
        <x-approval.input c="6" m="4" field="end_at" label="結束時間" class="datetimepicker" disabled="!isStart" placeholder="未輸入則不限制" />
        <!--內容-->
        <x-approval.richeditor c="6" m="12" field="content" label="內容" disabled="!canEdit" />
        <!--附件-->
        <x-approval.files c="12" m="12" field="attachments" label="附件 (限圖檔及PDF,會自動展開畫面)" acceptedFileTypes="image/*,application/pdf" :condition="$isStart" :file="$allData['mainData']['attachments'] ?? []" />
        <hr class="col-span-12 border-gray-300 my-2" />
        <!--發布對象-->
        <div class="col-span-12">
            <label class="label">發布對象</label>
            <div class="flex flex-col gap-2 mt-2">
                <div class="flex gap-2">
                    <label class="checkbox-wrapper flex-wrap">
                        <input type="checkbox" name="target_all" x-model="mainData.target_all" value="0" />
                        <span class="text-sm">全體員工</span>
                    </label>
                </div>
                <div class="flex gap-2" x-show="!mainData.target_all" x-cloak>
                    <div class="flex items-center">
                        <span class="text-sm">角色</span>
                    </div>
                    <div class="flex-1">
                        <select name="target_roles[]" class="tomselect" x-ref="targetRoles" x-model="mainData.target_roles" multiple>
                            @foreach($allData['options']['roles'] as $role)
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="flex gap-2" x-show="!mainData.target_all" x-cloak>
                    <div class="flex items-center">
                        <span class="text-sm">部門</span>
                    </div>
                    <div class="flex-1">
                        <select name="target_departs[]" class="tomselect" x-ref="targetDeparts" x-model="mainData.target_departs" multiple>
                            @foreach($allData['options']['departs'] as $depart)
                                <option value="{{ $depart->dept_id }}">{{ $depart->dept_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>
        <hr class="col-span-12 border-t border-gray-300 my-2" />
        <!--排除對象-->
        <div class="col-span-12">
            <label class="label">排除對象</label>
            <div class="flex flex-col gap-2 mt-2">
                <div class="flex gap-2">
                    <div class="flex items-center">
                        <span class="text-sm">角色</span>
                    </div>
                    <div class="flex-1">
                        <select name="exclude_roles[]" class="tomselect" x-ref="excludeRoles" x-model="mainData.excluded_roles" multiple>
                            @foreach($allData['options']['roles'] as $role)
                                <option value="{{ $role->id }}" >{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="flex gap-2">
                    <div class="flex items-center">
                        <span class="text-sm">部門</span>
                    </div>
                    <div class="flex-1">
                        <select name="exclude_departs[]" class="tomselect" x-ref="excludeDeparts" x-model="mainData.excluded_departs" multiple>
                            @foreach($allData['options']['departs'] as $depart)
                                <option value="{{ $depart->dept_id }}" >{{ $depart->dept_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-approval-form>