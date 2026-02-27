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
            this.createTable(`/basic/product/data`);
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
                    title: "產品編號",
                    field: "code",
                    width: 100,
                    headerFilter: "input",
                },
                {
                    title: "產品名稱",
                    field: "name",
                    width: 200,
                    headerFilter: "input",
                },
                { title: "品牌", field: "brand.name", width: "80", headerFilter: "input" },
                { title: "類別", field: "category.name", width: "80", headerFilter: "input" },
                { title: "單位", field: "unit.name", width: "80", headerFilter: "input" },
                {
                    title: "成本", field: "cost", width: "80", headerFilter: "input", formatter: function (cell) {
                        const value = cell.getValue();
                        return `<div class="tcenter">${parseNumber(value)}</div>`;
                    }
                },
                {
                    title: "售價", field: "price", width: "80", headerFilter: "input", formatter: function (cell) {
                        const value = cell.getValue();
                        return `<div class="tcenter">${parseNumber(value)}</div>`;
                    }
                },
                {
                    title: "最低庫存", field: "min_stock", width: "80", headerFilter: "input", formatter: function (cell) {
                        const value = cell.getValue();
                        return `<div class="tcenter">${parseNumber(value)}</div>`;
                    },
                },
                {
                    title: "最高庫存", field: "max_stock", width: "80", headerFilter: "input", formatter: function (cell) {
                        const value = cell.getValue();
                        return `<div class="tcenter">${parseNumber(value)}</div>`;
                    }
                },
                {
                    title: "是否批號", field: "is_batch", width: "80", formatter: function (cell) {
                        return cell.getValue() ? "✅" : "❌";
                    }
                },
                {
                    title: "是否序號", field: "is_serial", width: "80", formatter: function (cell) {
                        return cell.getValue() ? "✅" : "❌";
                    }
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
            GlobalModal.load(`/basic/product/create`, {
                width: '500px',
            });
        },
        showDetail(id) {
            GlobalModal.load(`/basic/product/create/${id}`, {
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
            await this.submitForm(`/basic/product/create`, {
                method: 'POST',
            });
        },
    }
}