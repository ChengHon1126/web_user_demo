//載入Table共用模組
import { tableMixin } from '@/tableMixin.js';
window.app = function () {
    return {
        ...tableMixin(),
        //初始化
        init() {
            //this.tableType = 'report';
            this.dataType = 'All';
            this.createTable(`/admin/new_bonus/data`);
            this.setDateTip('預計保養日');

        },
        searchFields: [
            { field: "contractno", type: "like" },

        ],
        //設置欄位
        setColumns() {
            return [
                { title: "獎金版本", field: "bonus_version.version", width: "100", frozen: true, headerFilter: "input" },
                { title: "客戶類別", field: "contract_type.name", width: "100", headerFilter: "list", headerFilterParams: { valuesLookup: true, clearable: true } },
                { title: "新舊客戶", field: "customer_type.name", width: "100", headerFilter: "list", headerFilterParams: { valuesLookup: true, clearable: true } },
                { title: "電梯類別", field: "elevator_type.name", width: "100", headerFilter: "list", headerFilterParams: { valuesLookup: true, clearable: true } },
                {
                    title: "折扣率範圍", field: "discount_rate_range", width: "200", headerFilter: "input",
                    formatter: function (cell) {
                        const rowData = cell.getRow().getData();
                        if (rowData.discount_max == 0) {
                            return `x >= ${rowData.discount_min}`;
                        }
                        if (rowData.discount_min == 0) {
                            return `x <= ${rowData.discount_max}`;
                        }
                        // let max = (rowData.discount_max * 100);
                        return `${rowData.discount_min} >= x >= ${rowData.discount_max}`;
                    }
                },
                // {
                //     title: "獎金係數", field: "bonus_rate", width: "100", headerFilter: "input", formatter(cell) {
                //         const rowData = cell.getRow().getData();
                //         return `${rowData.bonus_rate}`;
                //     }
                // },
                {
                    title: "獎金係數(%)", field: "bonus_rate_p", width: "100", headerFilter: "input", formatter(cell) {
                        const rowData = cell.getRow().getData();
                        return `${rowData.bonus_rate_p}`;
                    }
                },
                {
                    title: "狀態", field: "is_active_name", width: "100", headerFilter: "input", formatter(cell) {
                        const rowData = cell.getRow().getData();
                        return `${rowData.is_active_name}`;
                    }
                },

                // {
                //     title: "交接", field: "", width: "60", frozen: true,
                //     formatter: function (cell) {
                //         const rowData = cell.getRow().getData();
                //         if (isEdit || rowData.is_root) {
                //             return `
                //             <div class="btnZ-group">
                //                 <button class="btnZ-primary" @click="handover('${rowData.contractno}','${rowData.facilityno}')">交接</button>
                //             </div>
                //         `;
                //         } else {
                //             return '';
                //         }
                //     }
                // },
                // {
                //     title: "明細", field: "", width: "60", frozen: true,
                //     formatter: function (cell) {
                //         const rowData = cell.getRow().getData();
                //         return `
                //             <div class="btnZ-group">
                //                 <button class="btnZ-primary" @click="detail('${rowData.contractno}','${rowData.facilityno}')">明細</button>
                //             </div>
                //         `;
                //     }
                // },
                // { title: "合約號", field: "contractno", width: "100", frozen: true, headerFilter: "input" },
                // { title: "作番號", field: "facilityno", width: "90", frozen: true, headerFilter: "input" },
                // { title: "合約類型", field: "maintainance_type_name", width: "90", frozen: true, headerFilter: "list", headerFilterParams: { valuesLookup: true, clearable: true } },
                // { title: "併購廠商", field: "merge_company_name", width: "90", frozen: true, headerFilter: "list", headerFilterParams: { valuesLookup: true, clearable: true } },
                // { title: "客戶名稱", field: "custom", width: "160", frozen: true, headerFilter: "input" },
                // { title: "作番分區", field: "area_no", width: "80", frozen: true, headerFilter: "list", frozen: true, headerFilterParams: { valuesLookup: true, clearable: true } },
                // { title: "契約員人員", field: "salesperson", width: "100", headerFilter: "input" },
                // { title: "保養員人員", field: "repairerid", width: "100", headerFilter: "input" },
                // { title: "合約開始時間", field: "contract_start_date", width: "100", },
                // { title: "合約終止時間", field: "contract_end_date", width: "100", },
                // { title: "保養別", field: "maintainance_type", width: "60", headerFilter: "list", headerFilterParams: { valuesLookup: true, clearable: true } },
                // { title: "保養頻率", field: "maintain_period_name", width: "80", headerFilter: "list", headerFilterParams: { valuesLookup: true, clearable: true } },
                // { title: "保養金額(月)", field: "unit_price", width: "80", headerFilter: "list", headerFilterParams: { valuesLookup: true, clearable: true } },
                // { title: "值班", field: "", width: "60", headerFilter: "list", headerFilterParams: { valuesLookup: true, clearable: true } },
                // { title: "分區", field: "town", width: "80", headerFilter: "input" },
                // { title: "所居", field: "county", width: "80", headerFilter: "input" },
                // {
                //     title: "地址", field: "address", width: "150", headerFilter: "input",
                //     formatter: function (cell) {
                //         const rowData = cell.getRow().getData();
                //         if (rowData.address == null) return `<div>-</div>`
                //         return `<div class="tsmall">${rowData.address}</div>`;
                //     }
                // },
                // { title: "電話", field: "tel", width: "100", headerFilter: "input" },
                // { title: "連絡人", field: "promiser", width: "180", headerFilter: "input" },
                // { title: "類型", field: "wip_type", width: "80", headerFilter: "input", headerFilter: "list", headerFilterParams: { valuesLookup: true, clearable: true } },
                // { title: "汰改種類", field: "wip_renovate_type", width: "80", headerFilter: "list", headerFilterParams: { valuesLookup: true, clearable: true } },
                // { title: "樓層", field: "floor", width: "60", },
                // { title: "停數", field: "stop", width: "60", },
                // { title: "人乘", field: "person", width: "60", },
                // { title: "載重", field: "weight", width: "60", },
                // { title: "開門方式", field: "open", width: "60", },
                // { title: "速度", field: "speed", width: "60", },
                // { title: "廠牌", field: "brand", width: "60", headerFilter: "list", headerFilterParams: { valuesLookup: true, clearable: true } },
                // { title: "竣檢年度", field: "completion_year", width: "100", },
                // { title: "統一設備編碼", field: "license_id", width: "100", },
                // { title: "保養係數", field: "monthly_maintenance_x", width: "100", },
            ];
        },
        create() {
            GlobalModal.load(`new_bonus/create`);
        },
        // handover(contractno, facilityno) {
        //     // 交接邏輯
        //     GlobalModal.load(`/maintenance/maintenance_list/handover/${contractno}/${facilityno}`);
        // },
        // detail(contractno, facilityno) {
        //     // 明細邏輯
        //     window.open(`/maintenance/schedule/${contractno}/${facilityno}`, '_blank');
        // }
    }
}

import { formMixin } from '@/formMixin.js';
window.form = function () {
    return {
        ...formMixin(),
        condA: { op: '<=', val: 90 },   // 例：x >= 90
        condB: { op: '<', val: 100 },   // 例：x < 100（開放上限）
        toPayload() {
            const isMin = (op) => op === '>=' || op === '>';
            const isMax = (op) => op === '<=' || op === '<';
            let min = null, max = null;
            if (isMin(this.condA.op)) min = Number(this.condA.val) / 100; // 轉成 0~1
            if (isMax(this.condB.op)) max = Number(this.condB.val) / 100; // 轉成 0~1
            return { discount_min: min, discount_max: max, min_op: this.condA.op, max_op: this.condB.op };
        },

        previewRangePercent() {
            const fmt = (v) => v == null ? '—' : `${Number(v).toFixed(1).replace(/\.0$/, '')}%`;
            if (this.condA.val != null && this.condB.val == null) return `x ${this.condA.op} ${fmt(this.condA.val)}`;
            if (this.condA.val == null && this.condB.val != null) return `x ${this.condB.op} ${fmt(this.condB.val)}`;
            if (this.condA.val != null && this.condB.val != null) return `${fmt(this.condA.val)} ${this.condA.op} x ${this.condB.op} ${fmt(this.condB.val)}`;
            return '未設定';
        },
        init() {
            this.initData();
        },
        //發送表單
        async submit(e) {
            await this.submitForm('/admin/new_bonus/store');
        },
    }
}
