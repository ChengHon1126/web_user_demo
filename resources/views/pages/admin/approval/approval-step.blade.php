 <form x-data="step()" method="dialog" autocomplete="off">
    <div class="modal-header">
        <h3 class="text-lg pb-1.5">編輯節點</h3>
    </div>
    <div class="modal-body">
        @if($params['type'] == 'start')
        <h3 class="text-base mb-2 flex justify-between">
            <div>節點類型：<span class="blue">起草</span></div>
            <div class="nodeID"><span x-ref="nodeID"></span></div>
        </h3>
        <fieldset class="fieldset">
            <div class="relative">
                <label class="label">節點名稱</label>
                <input type="text" name="label" class="input w-full" value="{{ $params['label'] ?? '' }}"  x-model="nodeLabel"/>
            </div>
            <!-- <div class="relative">
                <label class="label">限制角色</label>
                <select name="roleId" class="tomselect" multiple>
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                    @endforeach
                </select>
            </div> -->
            <div class="mt-2">
                <label class="checkbox-wrapper">
                    <input type="checkbox" name="is_api" value="1" x-model="sendApi">
                    <span class="text-sm">提交後過執行API</span>
                </label>
            </div>
        </fieldset>
        @elseif($params['type'] == 'end')
        <h3 class="text-base mb-2 flex justify-between">
            <div>節點類型：<span class="blue">結束</span></div>
            <div class="nodeID"><span x-ref="nodeID"></span></div>
        </h3>
        <fieldset class="fieldset">
            <div class="relative">
                <label class="label">節點名稱</label>
                <input type="text" name="label" class="input w-full" value="{{ $params['label'] ?? '' }}"  x-model="nodeLabel"/>
            </div>
            <div class="mt-2">
                <label class="checkbox-wrapper">
                    <input type="checkbox" name="is_api" value="1" x-model="sendApi">
                    <span class="text-sm">結束時執行API</span>
                </label>
            </div>
        </fieldset>
        @elseif($params['type'] == 'single')
        <h3 class="text-base mb-2 flex justify-between">
            <div>節點類型：<span class="blue">單人簽核</span></div>
            <div class="nodeID"><span x-ref="nodeID"></span></div>
        </h3>
        <fieldset class="fieldset">
            <div>
                <label class="label">節點名稱</label>
                <div class="relative">
                    <input type="text" name="label" class="input w-full" value="{{ $params['label'] ?? '' }}"  x-model="nodeLabel" :readonly="sameName && approverType == '1'" required/>
                    <label class="checkbox-wrapper absolute right-[10px] top-[8px] z-10" x-show="approverType == '1'">
                        <input type="checkbox" value="1" x-model="sameName" @change="onSameNameChange">
                        <span class="text-sm">同角色名稱</span>
                    </label>
                </div>
            </div>
            <div>
                <label class="label w-full">簽核人員</label>
                <div class="flex gap-2 mb-1">
                    <label class="checkbox-wrapper rounds">
                        <input type="radio" name="approver_type" value="1" x-model="approverType">
                        <span class="text-sm">角色</span>
                    </label>
                    <!-- <label class="checkbox-wrapper rounds">
                        <input type="radio" name="approver_type" value="2" x-model="approverType">
                        <span class="text-sm">指定人員</span>
                    </label> -->
                    <label class="checkbox-wrapper rounds">
                        <input type="radio" name="approver_type" value="3" x-model="approverType">
                        <span class="text-sm">表單欄位人員</span>
                    </label>
                    <label class="checkbox-wrapper rounds">
                        <input type="radio" name="approver_type" value="4" x-model="approverType">
                        <span class="text-sm">特殊人員</span>
                    </label>
                </div>
                <div class="relative" x-show="approverType == '1'">
                    <select name="roleId" class="tomselect" @change="onRoleChange" x-ref="roleSelect" x-model="roleId" required>
                        <option value=" "></option>
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}">{{ $role->name }}</option>
                        @endforeach
                    </select>
                    <label class="checkbox-wrapper absolute right-[10px] top-[8px] z-10">
                        <input type="checkbox" value="1" x-model="areaAuto">
                        <span class="text-sm">自動判斷地區</span>
                    </label>
                </div>
                <div class="relative" x-show="approverType == '2'">
                    <select name="userId" class="tomselect" x-ref="userSelect" x-model="userId" required placeholder="無特殊需求請勿指定人員">
                        <option value=" "></option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}({{ $user->account_id }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="relative" x-show="approverType == '3'">
                    <input type="text" name="label" class="input w-full" x-model="fieldName" placeholder="sales_id"/>
                </div>
                <div class="relative" x-show="approverType == '4'">
                    <select name="special_user" class="tomselect" x-ref="specialUserSelect" x-model="specialUser" required>
                        <option value="">請選擇</option>
                        <option value="1">起草人</option>
                        <option value="2">起草人直屬上司</option>
                        <option value="3">上一節點直屬上司</option>
                    </select>
                </div>
            </div>
            <div class="mt-2">
                <label class="checkbox-wrapper">
                    <input type="checkbox" value="1" x-model="canSkip">
                    <span class="text-sm">找不到人員可以跳過此節點</span>
                </label>
            </div>
            <div class="mt-2">
                <label class="checkbox-wrapper">
                    <input type="checkbox" value="1" x-model="sendApi">
                    <span class="text-sm">簽核通過執行API</span>
                </label>
            </div>
        @elseif($params['type'] == 'parallel')
        <h3 class="text-base mb-2 flex justify-between">
            <div>節點類型：<span class="blue">會簽</span> <small>(全部都簽了才會通過)</small></div>
            <div class="nodeID"><span x-ref="nodeID"></span></div>
        </h3>
        <fieldset class="fieldset">
            <label class="label w-full">簽核人員</label>
            <div class="flex gap-2 mb-1">
                <label class="checkbox-wrapper rounds">
                    <input type="radio" name="approver_type" value="1" x-model="approverType">
                    <span class="text-sm">角色</span>
                </label>
                <label class="checkbox-wrapper rounds">
                    <input type="radio" name="approver_type" value="3" x-model="approverType">
                    <span class="text-sm">表單欄位人員</span>
                </label>
                <!-- <label class="checkbox-wrapper rounds">
                    <input type="radio" name="approver_type" value="4" x-model="approverType">
                    <span class="text-sm">特殊人員</span>
                </label> -->
            </div>
            <div class="relative" x-show="approverType == '1'">
                <!-- <label class="label">簽核角色</label> -->
                <select name="roleId" class="tomselect" @change="onRolesChange" x-ref="rolesSelect" x-model="roles" multiple>
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="relative" x-show="approverType == '3'">
                <input type="text" name="label" class="input w-full" x-model="modelName" placeholder="子表Model"/>
                <!-- <input type="text" name="label" class="input w-full mt-2" x-model="fieldName" placeholder="子表欄位名稱"/> -->
            </div>
            <div class="mt-2">
                <label class="checkbox-wrapper">
                    <input type="checkbox" name="is_api" value="1" x-model="sendApi">
                    <span class="text-sm">簽核通過執行API</span>
                </label>
            </div>
        @elseif($params['type'] == 'or')
        <h3 class="text-base mb-2 flex justify-between">
            <div>節點類型：<span class="blue">擇一簽核</span> <small>(任一簽核通過即可)</small></div>
            <div class="nodeID"><span x-ref="nodeID"></span></div>
        </h3>
        <fieldset class="fieldset">
            <div class="relative">
                <label class="label">簽核角色</label>
                <select name="roleId" class="tomselect" @change="onRolesChange" x-ref="rolesSelect" x-model="roles" multiple>
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mt-2">
                <label class="checkbox-wrapper">
                    <input type="checkbox" name="is_api" value="1" x-model="sendApi">
                    <span class="text-sm">簽核通過執行API</span>
                </label>
            </div>
        @elseif($params['type'] == 'conditional')
        <h3 class="text-base mb-2 flex justify-between">
            <div>節點類型：<span class="blue">條件判斷</span></div>
            <div class="nodeID"><span x-ref="nodeID"></span></div>
        </h3>
        <fieldset class="fieldset">
            <div class="relative">
                <label class="label">節點名稱</label>
                <input type="text" name="label" class="input w-full" value="{{ $params['label'] ?? '' }}"  x-model="nodeLabel"/>
            </div>
            <div class="mt-0">
                <label class="label w-full">判斷來源</label>
                <div class="flex gap-2 mb-1">
                    <label class="checkbox-wrapper rounds">
                        <input type="radio" name="condition_source" value="form" x-model="conditionSource">
                        <span class="text-sm">表單</span>
                    </label>
                    <label class="checkbox-wrapper rounds">
                        <input type="radio" name="condition_source" value="api" x-model="conditionSource">
                        <span class="text-sm">API</span>
                    </label>
                </div>
                <!-- <div class="text-sm">判斷用的API</div> -->
            </div>
            <div class="grid grid-cols-6 gap-2" x-show="conditionSource == 'form'">
                <div class="col-span-6">
                    <label class="label">條件欄位名稱</label>
                    <input type="text" class="input w-full" x-model="conditionField" placeholder="" />
                </div>            
            </div>
            <div class="grid grid-cols-12 gap-2" x-show="conditionSource == 'api'">
                <div class="col-span-3">
                    <label class="label">請求方式</label>
                    <select class="tomselect" x-model="apiMethod" x-ref="apiMethodSelect">
                        <option value="GET">GET</option>
                        <option value="POST">POST</option>
                        <option value="PUT">PUT</option>
                        <option value="DELETE">DELETE</option>
                    </select>
                </div>
                <div class="col-span-9">
                    <label class="label">API路徑</label>
                    <input type="text" class="input w-full" value="" x-model="apiUrl" placeholder="api/example/update/${model.id}" />
                </div>
                <div class="col-span-12">
                    <label class="label">API參數名稱 (選填)</label>
                    <textarea class="input w-full py-2 resize-none whitespace-pre-wrap break-words" x-model="apiParams" placeholder="JSON格式" rows="3" x-init="resize($el)" @input="resize($el)" x-effect="conditionSource=='api' && $nextTick(() => resize($el))"></textarea>
                </div>
                <div class="col-span-12">
                    <label class="label">API註解</label>
                    <input type="text" class="input w-full" value="" x-model="apiComment" placeholder="做什麼事情" />
                </div>
            </div>

            <div class="mt-2">
                <div class="label mb-1">條件路徑設定</div>
                <template x-for="(edge, idx) in conditions" :key="edge.id">
                    <div class="grid grid-cols-8 gap-2 mb-2">
                        <div class="col-span-1 flex items-center">
                            <div class="text-gray-600 text-base pl-1" x-text="edge.target"></div>
                        </div>
                        <div class="col-span-4">
                            <input type="text" class="input w-full" placeholder="路徑名稱" x-model="edge.label" @input="onEdgeLabelChange(idx, 'label', $event.target.value)">
                        </div>
                        <div class="col-span-3">
                            <input type="text" class="input w-full" placeholder="判斷值" x-model="edge.value" @input="onEdgeLabelChange(idx, 'value', $event.target.value)">
                        </div>
                    </div>
                </template>
                <template x-if="conditions.length === 0">
                    <div class="red">請先於流程圖建立條件節點的連線</div>
                </template>
            </div>

        @elseif($params['type'] == 'decision')
        <h3 class="text-base mb-2 flex justify-between">
            <div>節點類型：<span class="blue">人工決策</span></div>
            <div class="nodeID"><span x-ref="nodeID"></span></div>
        </h3>
        <fieldset class="fieldset">
            <div class="relative">
                <label class="label">節點名稱</label>
                <input type="text" name="label" class="input w-full" value="{{ $params['label'] ?? '' }}"  x-model="nodeLabel"/>
            </div>

        @elseif($params['type'] == 'api')
        <h3 class="text-base mb-2 flex justify-between">
            <div>節點類型：<span class="blue">API</span></div>
            <div class="nodeID"><span x-ref="nodeID"></span></div>
        </h3>
        <fieldset class="fieldset">
            <div class="relative">
                <label class="label">節點名稱</label>
                <input type="text" name="label" class="input w-full" value="{{ $params['label'] ?? '' }}"  x-model="nodeLabel"/>
            </div>

        @endif
            @if($params['type'] != 'conditional')
            <div class="grid grid-cols-12 gap-2" x-show="sendApi">
                <div class="col-span-3">
                    <label class="label">請求方式</label>
                    <select class="tomselect" x-model="apiMethod" x-ref="apiMethodSelect">
                        <option value="GET">GET</option>
                        <option value="POST">POST</option>
                        <option value="PUT">PUT</option>
                        <option value="DELETE">DELETE</option>
                    </select>
                </div>
                <div class="col-span-9">
                    <label class="label">API路徑</label>
                    <input type="text" class="input w-full" value="" x-model="apiUrl" placeholder="api/example/update/${model.id}"/>
                </div>
                <div class="col-span-12">
                    <label class="label">API參數名稱 (選填)</label>
                    <textarea class="input w-full py-2 resize-none whitespace-pre-wrap break-words" x-model="apiParams" placeholder="JSON格式" rows="3" x-init="resize($el)" @input="resize($el)" x-effect="sendApi && $nextTick(() => resize($el))"></textarea>
                </div>
                <div class="col-span-12">
                    <label class="label">API註解</label>
                    <input type="text" class="input w-full" value="" x-model="apiComment" placeholder="做什麼事情" />
                </div>
            </div>
            @endif
        </fieldset>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-accent flex-1" @click="onConfirm">確定</button>
    </div>
</form>