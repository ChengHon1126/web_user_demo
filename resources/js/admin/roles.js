//載入Table共用模組
import { tableMixin } from '@/tableMixin.js';
window.app = function () {
    return {
        ...tableMixin(),
        //全域搜尋欄位
        searchFields: [
            {field: "name", type: "like"},
        ],
        //初始化
        init() {
            this.createTable(`/admin/roles/data`);
        },
        //設置欄位
        setColumns() {
            return [
                {title:"角色", field:"name", width:"200", headerFilter:"input",
                    formatter: function(cell){
                        const rowData = cell.getRow().getData();
                        if (rowData.name == "超級管理員") {
                            return `<span class="red">${rowData.name}</span>`;
                        }
                        return rowData.name;
                    }
                },
                {title:"擁有人數", field:"users_count", width:"80",
                    formatter: function(cell){
                        const value = cell.getValue();
                        if (value === 0) {
                            return `<span class="gray">${value}</span>`;
                        }
                        return value;
                    }
                },
                {title:"備註", field:"remark", width:"200"},
                {title:"操作", width:"200", headerSort: false,
                    formatter: function(cell){
                        const rowData = cell.getRow().getData();
                        if (rowData.name === '超級管理員') {
                            return '';
                        }
                        return `
                            <div class="btnZ-group">
                                <button class="btnZ-primary" @click="editModal('${rowData.id}')">編輯</button>
                                <button class="btnZ-neutral" @click="permissionModal('${rowData.id}')">設定權限</button>
                            </div>
                        `;
                    },
                },
            ];
        },
        //新增 => 由Command新增
        /* addModal() {
            GlobalModal.load(`/admin/roles/create`);
        }, */
        //編輯
        editModal(id) {
            GlobalModal.load(`/admin/roles/${id}/edit`);
        },
        //編輯權限
        permissionModal(id) {
            GlobalModal.load(`/admin/roles/${id}/permissions`, {
                width: '80dvw'
            });
        },
    }
}

import { formMixin } from '@/formMixin.js';
window.form = function () {
    return {
        ...formMixin(),
        init() {
            this.initData();
        },
        //定義驗證規則
        rules() {
            return {
                
            };
        },
        //發送表單
        async submit() {
            await this.submitForm('/admin/roles', {
                validation: this.rules(),
            });
        },
    }
}
window.permissionForm = function () {
    return {
        ...formMixin(),
        init() {
            this.initData();
        },
        //發送表單
        async submit() {
            await this.submitForm(`/admin/roles/${this.Id}/permissions`, {
                keepUrl: true,
                method: 'PUT',
            });
        },
    }
}