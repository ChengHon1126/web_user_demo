//載入Table共用模組
import { tableMixin } from '@/tableMixin.js';
window.app = function () {
    return {
        ...tableMixin(),
        //初始化
        init() {
            this.createTable(`/admin/equipment/software/types/data`);
        },
        searchFields: [
            { field: "code", type: "like" },
            { field: "name", type: "like" },
            { field: "remarks", type: "like" },
            { field: "created_by", type: "like" },
        ],
        //設置欄位
        setColumns() {
            return [
                {title: "類型代碼", field: "code", width: "100", headerFilter: "input"},
                {title: "軟體名稱", field: "name", width: "100", headerFilter: "input"},
                {title: "備註", field: "remarks", width: "140", headerFilter: "input"},
                {title: "建立人", field: "created_by", width: "70", headerFilter: "input"},
                {title: "建立時間", field: "created_at", width: "130", headerFilter: "input"},
                {
                    title:"操作",
                    field:"operation",
                    width:"130",
                    headerSort:false,
                    formatter(cell){
                        const rowData = cell.getRow().getData();
                        const isSuperAdmin = auth.roles.includes('超級管理員');
                        let btns = '';
                        if (auth.user.id===rowData.created_id || isSuperAdmin || auth.permissions.includes('menu.1011.edit')) {
                            btns += `<button class="btnZ-accent btnZ-sm" @click="editItem('${rowData.id}')">編輯</button>`;
                        }
                        if (auth.user.id===rowData.created_id || isSuperAdmin || auth.permissions.includes('menu.1011.delete')) {
                            btns += `<button class="btnZ-error btnZ-sm" @click="deleteItem('${rowData.id}')">刪除</button>`;
                        }
                        return `<div class="btnZ-group">${btns}</div>`;
                    }
                },
            ];
        },
        addModal() {
            GlobalModal.load(`/admin/equipment/software/types/create`);
        },
        editItem(id) {
            GlobalModal.load(`/admin/equipment/software/types/${id}/edit`);
        },
        deleteItem(id) {
            this.deleteConfirm(`/admin/equipment/software/types/${id}`, {
                title: '確定要刪除嗎？',
            });
        },
    }
}
import { formMixin } from '@/formMixin.js';
import { initMixin } from '@/initMixin.js';
window.form = function () {
    return {
        ...formMixin(),
        ...initMixin(),
        init() {
            this.initData();
        },
        // 定義驗證規則
        rules() {
            return {
                code: [{type: 'required', message: '必填欄位'},],
                name: [{type: 'required', message: '必填欄位'},],
            };
        },
        //發送表單
        async submit(e) {
            await this.submitForm('/admin/equipment/software/types',{
                validation: this.rules(),
            });
        },
    }
}
