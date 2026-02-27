// 載入 Table 共用模組
import { tableMixin } from "@/tableMixin.js";
import { formMixin } from '@/formMixin.js';
import { parseNumber } from '@/formatMixin.js';
import { formatCurrency } from '@/formatMixin.js';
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
            this.createTable(`/basic/warehouse/data`);
            // this.setDateTip('簽約日');
        },

        // 設置欄位
        setColumns() {
            return [
                {
                    title: "操作",
                    width: 80,
                    formatter: function (cell) {
                        const rowData = cell.getRow().getData();
                        return `
                            <button class="btnZ-primary" @click="showDetail('${rowData.id}')">修正</button>
                        `;
                    },
                },
                {
                    title: "倉庫編號",
                    field: "code",
                    width: 80,
                    headerFilter: "input",
                },
                {
                    title: "倉庫名稱",
                    field: "name",
                    width: 100,
                    headerFilter: "input",
                },
                {
                    title: "地址",
                    field: "address",
                    width: 200,
                    headerFilter: "input",
                },
                {
                    title: "狀態",
                    field: "is_active",
                    width: 100,
                    formatter: function (cell) {
                        return cell.getValue() ? "✅" : "❌";
                    },
                },
            ];
        },
        create() {
            GlobalModal.load(`/basic/warehouse/create`, {
                width: '500px',
            });
        },
        showDetail(id) {
            GlobalModal.load(`/basic/warehouse/create/${id}`, {
                // width: '600px',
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
            await this.submitForm(`/basic/warehouse/create`, {
                method: 'POST',
            });
        },
    }
}