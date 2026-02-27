//載入Table共用模組
import { tableMixin } from '@/tableMixin.js';
window.app = function () {
    return {
        ...tableMixin(),
        //初始化
        init() {
            this.createTable(`/admin/equipment/types/data`);
        },
        searchFields: [
            { field: "category", type: "like" },
            { field: "code", type: "like" },
            { field: "name", type: "like" },
            { field: "description", type: "like" },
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
                    title: "類別分類",
                    field: "category",
                    width: "100",
                    headerFilter: "list",
                    headerFilterParams: {valuesLookup: true, clearable: true},
                },
                {title: "設備代碼", field: "code", width: "100", headerFilter: "input"},
                {title: "類別名稱", field: "name", width: "100", headerFilter: "input"},
                {title: "類型說明", field: "description", width: "140", headerFilter: "input"},
                {title: "資產數量", field: "equipments", width: "70", headerFilter: "input"},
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
            GlobalModal.load(`/admin/equipment/types/create`);
        },
        editItem(id) {
            GlobalModal.load(`/admin/equipment/types/${id}/edit`);
        },
        deleteItem(id) {
            this.deleteConfirm(`/admin/equipment/types/${id}`, {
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
                code: [{type: 'required', message: '必填欄位'},],
                name: [{type: 'required', message: '必填欄位'},],
                category: [{type: 'required', message: '必填欄位'},],
                is_active: [{type: 'required', message: '必填欄位'},],
            };
        },

        /**
         * 更新代碼預覽 (從後端即時查詢)
         */
        async updateCodePreview(category) {
            if (!category) {
                this.codePreview = '';
                return;
            }

            this.isLoadingCode = true;

            try {
                const response = await fetch(`/admin/equipment/types/next-code?category=${category}`);
                const data = await response.json();

                if (data.success) {
                    this.codePreview = data.code;
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: '錯誤',
                        text: data.message || '無法取得代碼',
                    });
                    this.codePreview = '';
                }
            } catch (error) {
                console.error('無法取得代碼:', error);
                Swal.fire({
                    icon: 'error',
                    title: '網路錯誤',
                    text: '無法連接伺服器,請稍後再試',
                });
                this.codePreview = '';
            } finally {
                this.isLoadingCode = false;
            }
        },
        //發送表單
        async submit(e) {
            await this.submitForm('/admin/equipment/types',{
                validation: this.rules(),
            });
        },
    }
}
