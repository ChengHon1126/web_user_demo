// 載入 Table 共用模組
import { tableMixin } from "@/tableMixin.js";
import { formMixin } from '@/formMixin.js';

// 主程式
window.app = function () {
    return {
        ...tableMixin(),

        // 全域搜尋欄位
        searchFields: [
            { field: "code", type: "like" },
            { field: "name", type: "like" },
        ],

        // 初始化
        init() {
            // 建立 Table
            this.createTable(`/basic/unit/data`);
            // this.setDateTip('簽約日');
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
                    title: "單位編號",
                    field: "code",
                    width: 100,
                    headerFilter: "input",
                },
                {
                    title: "單位名稱",
                    field: "name",
                    width: 200,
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
            ];
        },
        create() {
            GlobalModal.load(`/basic/unit/create`, {
                width: '500px',
            });
        },
        showDetail(id) {
            GlobalModal.load(`/basic/unit/create/${id}`, {
                // width: '600px',
            });
        }
    };
};

window.createUnitForm = function () {
    return {
        ...formMixin(),
        init() {
            this.initData();
        },
        //發送表單
        async submit() {
            await this.submitForm(`/basic/unit/create`, {
                method: 'POST',
            });
        },
    }
}