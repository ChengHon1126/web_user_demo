//載入Table共用模組
import { tableMixin } from '@/tableMixin.js';
window.app = function () {
    return {
        ...tableMixin(),
        //全域搜尋欄位
        searchFields: [
            {field:"name", type:"like"},
            {field:"path", type:"like"},
        ],
        //初始化
        init() {
            this.createTable(`/admin/menu/data`,{
                dataTree: true,
                dataTreeStartExpanded: true,
                dataTreeFilter: true,
            });
        },
        //設置欄位
        setColumns() {
            return [
                {title:"選單", field:"name", width:"200", hozAlign:"left", cssClass:"!px-4", headerFilter:"input"},
                {title:"路徑", field:"path", width:"150"},
                {title:"順序", field:"seq", width:"80"},
                {title:"目前維護人", field:"maintainer", width:"100",
                    formatter: function(cell){
                        const value = cell.getValue();
                        if (value == "無") {
                            return `<span class="gray">無</span>`;
                        }
                        return value;
                    }
                },
                {title:"備註", field:"remark", width:"200"},
                {title:"建立時間", field:"created_at", width:"150"},
                {title:"操作", hozAlign:"center", width:"170", headerSort: false,
                    formatter: function(cell){
                        const rowData = cell.getRow().getData();
                        if(rowData.type == 'main') {
                            return `
                                <div class="btnZ-group">
                                    <button class="btnZ-primary" @click="editModal('${rowData.id}')">編輯</button>
                                </div>
                            `;
                        }else{
                            return `
                                <div class="btnZ-group">
                                    <button class="btnZ-neutral" @click="roleModal('${rowData.id}')">角色</button>
                                    <button class="btnZ-primary" @click="editModal('${rowData.id}')">編輯</button>
                                    <!--<button class="btnZ-error" @click="handleDelete('${rowData.id}')">刪除</button>-->
                                </div>
                            `;
                        }
                    },
                },
            ];
        },
        //編輯
        editModal(id) {
            GlobalModal.load(`/admin/menu/${id}`);
        },
        //刪除
        handleDelete(id) {
            this.deleteConfirm(`/admin/menu/${id}`, {
                title: '確定要刪除嗎？',
                text: '刪除後無法復原！如果此選單有子項目，子項目也會一併刪除。'
            });
        },
        //角色
        roleModal(id) {
            GlobalModal.load(`/admin/menu/${id}/role`,{
                width: '700px'
            });
        },
    }
}

import { formMixin } from '@/formMixin.js';
window.form = function () {
    return {
        ...formMixin(),
        parentValue: '-1',
        init() {
            this.initData();
            this.initValue();
        },
        initValue() {
            this.initFormValue('parent', 'parentValue', '-1');
        },        
        // 定義驗證規則
        rules() {
            return {
                parent: [
                    { 
                        type: 'custom', 
                        validator: (value) => {
                            const parentField = this.$el.querySelector('[name="parent"]');
                            if (parentField?.disabled) return true;
                            // 非 disabled 狀態下必填
                            return value && value.toString().trim() !== '' ? true : '請選擇父層選單';
                        }
                    }
                ],
                name: [
                    { type: 'required', message: '必填欄位' },
                ],
                path: [
                    { type: 'required', message: '必填欄位' },
                ],
                seq: [
                    { type: 'required', message: '必填欄位' },
                ],
            };
        },
        //發送表單
        async submit(e) {
            await this.submitForm('/admin/menu', {
                validation: this.rules(),
            });
        },
    }
}
window.copiedIds = [];
window.role = function () {
    return {
        ...formMixin(),
        copiedIds: [],
        selectedCounts: {},
        init() {
            this.initData();
            this.copiedIds = window.copiedIds;
            console.log('copiedIds:', this.copiedIds);
            this.selectedCounts['view'] = this.$refs[`viewSelect`].selectedOptions.length;
            this.selectedCounts['create'] = this.$refs[`createSelect`].selectedOptions.length;
            this.selectedCounts['edit'] = this.$refs[`editSelect`].selectedOptions.length;
            this.selectedCounts['delete'] = this.$refs[`deleteSelect`].selectedOptions.length;
            ['view','create','edit','delete'].forEach(type => {
                const select = this.$refs[`${type}Select`];
                if (select) {
                    this.selectedCounts[type] = select.selectedOptions.length;
                    select.addEventListener('change', () => {
                        this.updateSelectedCount(type);
                    });
                }
            });
        },
        updateSelectedCount(type) {
            this.selectedCounts[type] = this.$refs[`${type}Select`].selectedOptions.length;
        },
        copyFrom(type) {
            const select = this.$refs[`${type}Select`];
            this.copiedIds = [...select.tomselect.items];
            window.copiedIds = this.copiedIds;
        },
        pasteTo(type) {
            const select = this.$refs[`${type}Select`];
            select.tomselect.setValue(this.copiedIds);
            this.updateSelectedCount(type); //同步數量
        },
        //發送表單
        async submit(e) {
            await this.submitForm(`/admin/menu/${this.Id}/role`, {
                keepUrl: true,
                method: 'PUT',
            });
        },
    }
}
