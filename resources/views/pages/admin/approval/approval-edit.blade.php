 <form x-data="form()" method="dialog" autocomplete="off" @submit.prevent="submit">
    @if($isEdit)
        <input type="hidden" name="id" value="{{ $data->id }}">
    @endif
    <div class="modal-header">
        <h3 class="text-lg pb-1.5">{{ $isEdit ? '編輯流程' : '新增流程' }}</h3>
    </div>
    <div class="modal-body">
        <fieldset class="fieldset">
            <div class="grid grid-cols-{{ $isEdit ? '10' : '8' }} gap-2">
                <div class="col-span-{{ $isEdit ? '2' : '2' }}">
                    <label class="label">流程名稱</label>
                    <input type="text" name="name" class="input w-full" value="{{ $isEdit ? $data->name : '' }}" placeholder="裝試機汰改日誌" />
                </div>
                <div class="col-span-2">
                    <label class="label">Slug(程式抓取用的別名)</label>
                    <input type="text" name="slug" class="input w-full" value="{{ $isEdit ? $data->slug : '' }}" placeholder="InstallDailyLog" />
                </div>
                <div class="col-span-3">
                    <label class="label">Controller</label>
                    <input type="text" name="form_controller" class="input w-full" value="{{ $isEdit ? $data->form_controller : '' }}" placeholder="Approval\InstallDailyLogController" />
                </div>
                <div class="col-span-1">
                    <label class="label">高度(px)</label>
                    <input type="text" name="height" class="input w-full" value="{{ $isEdit ? $data->height : '' }}" placeholder="20的倍數" />
                </div>
                @if($isEdit)
                <div class="col-span-1">
                    <label class="label">版本號</label>
                    <div class="input w-full justify-center inputTxt">v{{ $isEdit ? $data->current_version : '1' }}</div>
                </div>
                <div class="col-span-1">
                    <label class="label">狀態</label>
                    <div class="input w-full justify-center inputTxt">
                        @if($data->flow_status==1)
                            <span class="green">已發布</span>
                        @elseif($data->flow_status==0)
                            <span class="">草稿</span>
                        @else
                            <span class="red">已停用</span>
                        @endif
                    </div>
                    <!-- <input type="text" class="input w-full text-center" value="" readonly/> -->
                </div>
                @endif
            </div>
            <!-- <div class="grid grid-cols-8 gap-2">
                <div class="col-span-6">
                    <label class="label">Controller</label>
                    <input type="text" name="form_controller" class="input w-full" value="{{ $isEdit ? $data->form_controller : '' }}" placeholder="Approval\InstallDailyLogController" />
                </div> -->
                <!-- <div class="col-span-1">
                    <label class="label">Controller Method</label>
                    <input type="text" name="form_method" class="input w-full" value="{{ $isEdit ? $data->form_method : '' }}" placeholder="show" />
                </div>
                <div class="col-span-1">
                    <label class="label">Param Key</label>
                    <input type="text" name="form_param_key" class="input w-full" value="{{ $isEdit ? $data->form_param_key : '' }}" placeholder="id" />
                </div> -->
            <!-- </div> -->
            <div class="grid grid-cols-35 gap-2">
                <div class="col-span-32">
                    <label class="label">流程圖</label>
                    <div class="flow-container">
                        <!-- <div x-ref="drawflow" class="flow-wrapper" style="display:none"></div> -->
                        <div id="vue-flow" class="vue-flows editMode"></div>
                        <input type="hidden" value="{{ $isEdit && $data->flow_definition ? json_encode($data->flow_definition, JSON_UNESCAPED_UNICODE) : '' }}" x-ref="flowDefinition" />
                    </div>
                </div>
                <div class="col-span-3">
                    <label class="label">　</label>
                    <div class="flow-toolbar flex flex-col gap-2">
                        <button type="button" class="btn btn-md btn-red2 px-0" @click="vueApp.addNode(1)">單人簽核</button>
                        <button type="button" class="btn btn-md btn-red2 px-0" @click="vueApp.addNode(2)">會簽</button>
                        <button type="button" class="btn btn-md btn-red2 px-0" @click="vueApp.addNode(3)">擇一簽核</button>
                        <button type="button" class="btn btn-md btn-red2 px-0" @click="vueApp.addNode(4)">API節點</button>
                        <button type="button" class="btn btn-md btn-red2 px-0" @click="vueApp.addNode(5)">條件判斷</button>
                        <button type="button" class="btn btn-md btn-red2 px-0" @click="vueApp.addNode(6)">人工決策</button>
                        <!-- <button type="button" class="btn btn-md btn-error" @click="clearAll()">清空</button> -->
                        <!-- <button type="button" class="btn btn-md btn-red2" @click="saveFlow()">匯出流程</button> -->
                    </div>
                </div>
            </div>
        </fieldset>
    </div>
    <div class="modal-footer gap-2">
        @if($isEdit)
            @if($data->flow_status==0)
            <button type="submit" class="btn btn-accent flex-1" value="save" x-ref="btn">儲存草稿</button>
            @endif
            <button type="submit" class="btn btn-purple flex-1" value="publish" x-ref="btn">存檔並發佈新版本 (既有流程會用舊流程)</button>
        @else
            <button type="submit" class="btn btn-accent flex-1" value="save" x-ref="btn">新增為草稿</button>
            <button type="submit" class="btn btn-purple flex-1" value="publish" x-ref="btn">新增並發佈</button>
        @endif
    </div>
</form>