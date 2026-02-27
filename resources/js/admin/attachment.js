//載入Table共用模組
import { tableMixin } from '@/tableMixin.js';
window.app = function () {
    return {
        ...tableMixin(),
        //全域搜尋欄位
        searchFields: [
            {field: "title", type: "like"},
        ],
        //初始化
        init() {
            this.dateType = 'none';
            this.createTable(`/admin/attachment/data`);
        },
        //設置欄位
        setColumns() {
            return [
                {title:"置頂", field:"is_pinned", width:"50", headerFilter:"list", headerFilterParams:{values:{"":"全部",true:"是",false:"否"}},
                    formatter:(cell) =>  (cell.getValue()) === true ? '<i class="orange fa-solid fa-thumbtack"></i>' : ''
                },
                {title:"標題", field:"title", width:"300", headerFilter:"input"},
                {title:"附件", field:"file_urls", width:"80", headerSort: false,
                    formatter: function(cell){
                        const rowData = cell.getRow().getData();
                        return rowData.file_urls.length ? rowData.file_urls.map(file => `
                            <div class="btnZ-group">
                                <button class="btnZ btnZ-secondary btnZ-sm cursor-pointer" @click="GlobalModal.preview('${file.url}')">
                                    <span class="material-symbols-outlined">document_search</span>
                                </button>
                                <a href="${file.download}" class="btnZ btnZ-secondary btnZ-sm cursor-pointer"">
                                    <span class="material-symbols-outlined">download</span>
                                </a>
                            </div>
                        `).join('') : '';
                    }
                },
                {title:"建立人", field:"created_by", width:"70", headerFilter:"input"},
                {title:"建立時間", field:"created_at", width:"130", headerFilter:"input"},
                {title:"更新人", field:"updated_by", width:"70", headerFilter:"input"},
                {title:"更新時間", field:"updated_at", width:"130", headerFilter:"input"},
                {
                    title:"操作",
                    field:"operation",
                    width:"150",
                    headerSort:false,
                    formatter(cell){
                        const rowData = cell.getRow().getData();
                        const isSuperAdmin = auth.roles.includes('超級管理員');
                        let btns = '';
                        if (auth.user.id===rowData.created_id || isSuperAdmin || auth.permissions.includes('menu.1007.edit')) {
                            btns += `<button class="btnZ-accent btnZ-sm" @click="editItem('${rowData.id}')">編輯</button>`;
                        }
                        if (auth.user.id===rowData.created_id || isSuperAdmin || auth.permissions.includes('menu.1007.delete')) {
                            btns += `<button class="btnZ-error btnZ-sm" @click="deleteItem('${rowData.id}')">刪除</button>`;
                        }
                        return `<div class="btnZ-group">${btns}</div>`;
                    }
                },
            ];
        },
        //新增
        addModal() {
            GlobalModal.load(`/admin/attachment/create`);
        },
        editItem(id) {
            GlobalModal.load(`/admin/attachment/${id}/edit`);
        },
        deleteItem(id) {
            this.deleteConfirm(`/admin/attachment/${id}`, {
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
                title: [
                    { type: 'required', message: '必填欄位' },
                ],
                is_pinned: [
                    { type: 'required', message: '必填欄位' },
                ],
            };
        },
        //發送表單
        async submit(e) {
            await this.submitForm('/admin/attachment',{
                validation: this.rules(),
            });
        },
    }
}
