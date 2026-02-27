//載入Table共用模組
import { tableMixin } from '@/tableMixin.js';
window.app = function () {
    return {
        ...tableMixin(),
        //初始化
        init() {
            this.createTable(`/admin/equipment/software/data`);
        },
        searchFields: [
            { field: "software_types.name", type: "like" },
            { field: "serial_number", type: "like" },
            { field: "remarks", type: "like" },
            { field: "created_by", type: "like" },
        ],
        //設置欄位
        setColumns() {
            return [
                {
                    title: "狀態",
                    field: "is_active",
                    width: "50",
                    headerFilter: "list",
                    headerFilterParams: {values: {"": "全部", true: "是", false: "否"}},
                    formatter: (cell) => (cell.getValue()) === true ? '<i class="green fa-solid fa-circle-check"></i>' : '<i class="red fa-solid fa-circle-xmark"></i>'
                },
                {
                    title: "軟體類型",
                    field: "software_types.name",
                    width: "100",
                    headerFilter: "list",
                    headerFilterParams: {valuesLookup: true, clearable: true},
                },
                {title: "序號", field: "serial_number", width: "250", headerFilter: "input"},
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
            GlobalModal.load(`/admin/equipment/software/create`);
        },
        editItem(id) {
            GlobalModal.load(`/admin/equipment/software/${id}/edit`);
        },
        deleteItem(id) {
            this.deleteConfirm(`/admin/equipment/software/${id}`, {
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
        codePreview: '',      // 代碼預覽
        isLoadingCode: false, // 載入狀態
        init() {
            this.initData();
        },
        // 定義驗證規則
        rules() {
            return {
                equipment_software_type_id: [{type: 'required', message: '必填欄位'},],
                serial_number: [{type: 'required', message: '必填欄位'},],
                is_active: [{type: 'required', message: '必填欄位'},],
            };
        },

        //發送表單
        async submit(e) {
            await this.submitForm('/admin/equipment/software',{
                validation: this.rules(),
            });
        },
    }
}
