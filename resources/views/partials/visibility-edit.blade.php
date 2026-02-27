 <form method="dialog" autocomplete="off">
    <div class="modal-header flex-col !items-start">
        <h3 class="text-lg pb-0">選擇您要顯示的欄位</h3>
        <div class="ft14 red2">只會記憶在同一台電腦的同一種瀏覽器</div>
    </div>
    <div class="modal-body">
        <div class="flex gap-2 mb-4">
            <button type="button" class="btn btn-sm btn-purple" @click="col_selectAll">全選</button>
            <button type="button" class="btn btn-sm btn-purple" @click="col_clearAll">全部移除</button>
            <div class="ml-auto flex gap-2" x-show="tableName == 'wipwhole'">
                <button type="button" class="btn btn-sm btn-secondary" @click="col_setDefaults('大日程生產')">生產</button>
                <button type="button" class="btn btn-sm btn-secondary" @click="col_setDefaults('大日程工務')">工務</button>
            </div>
        </div>
        <fieldset class="fieldset">
            <div class="grid grid-cols-3 gap-2">
                <template x-for="(col, index) in columns" :key="col.field">
                    <label class="checkbox-wrapper flex items-center gap-2"
                        :style="`grid-row: ${index % Math.ceil(columns.length / 3) + 1}; grid-column: ${Math.floor(index / Math.ceil(columns.length / 3)) + 1};`">
                        <input type="checkbox" x-model="col.visible">
                        <span class="text-sm" x-text="col.title"></span>
                    </label>
                </template>
            </div>
        </fieldset>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-accent flex-1" @click="confirmVisibility">儲存設定</button>
    </div>
</form>