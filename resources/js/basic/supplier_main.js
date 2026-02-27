// 載入 Table 共用模組
import { tableMixin } from "@/tableMixin.js";
import { formMixin } from '@/formMixin.js';

// 主程式
window.app = function () {
    return {
        ...tableMixin(),

        // 全域搜尋欄位
        searchFields: [
            { field: "供應商編號", type: "like" },
            { field: "供應商名稱", type: "like" },
            { field: "幣別", type: "like" },
        ],

        // 初始化
        init() {
            // 建立 Table
            const table = this.createTable(
                `/procurement/supplier_main/data`
            );
            window.table = table; // 確保存到全域
        },

        // 設置欄位
        setColumns() {
            return [
                {
                    title: "操作",
                    width: 100,
                    formatter: function (cell) {
                        const rowData = cell.getRow().getData();
                        return `
                            <button class="btnZ-primary" @click="showDetail('${rowData.id}')">修正</button>
                        `;
                    },
                },
                {
                    title: "供應商編號",
                    field: "code",
                    width: 100,
                    headerFilter: "input",
                },
                {
                    title: "供應商名稱",
                    field: "name",
                    width: 200,
                    headerFilter: "input",
                },
                {
                    title: "負責人",
                    field: "contact",
                    width: 100,
                    headerFilter: "input",
                },
                {
                    title: "電話",
                    field: "phone",
                    width: 100,
                    headerFilter: "input",
                },
                {
                    title: "狀態",
                    field: "is_active",
                    width: 100,
                    headerFilter: "input",
                    formatter: function (cell) {
                        return cell.getValue() ? "✅" : "❌";
                    },
                },
                // {
                //     title: "操作",
                //     field: "供應商編號",
                //     width: 100,
                //     formatter: function (cell) {
                //         const rowData = cell.getRow().getData();
                //         return `
                //             <button class="btnZ-primary" onclick="showDetail('${rowData.供應商編號}')">詳情</button>
                //         `;
                //     },
                // },
            ];
        },
        create() {
            GlobalModal.load(`/procurement/supplier_main/create`, {
                width: '600px',
            });
        },
        showDetail(id) {
            GlobalModal.load(`/procurement/supplier_main/create/${id}`, {
                width: '600px',
            });
        }
    };
};

window.createForm = function () {
    return {
        ...formMixin(),
        init() {
            this.initData();
        },
        //發送表單
        async submit() {
            await this.submitForm(`/procurement/supplier_main/create`, {
                method: 'POST',
            });
        },
    }
}