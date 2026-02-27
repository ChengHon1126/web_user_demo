//載入Table共用模組
import { tableMixin } from '@/tableMixin.js';
import { formatCurrency } from '@/formatMixin.js';
window.app = function () {
    return {
        ...tableMixin(),
        //初始化
        init() {
            this.createTable(`/admin/equipment/data`);
        },
        searchFields: [
            { field: "equipment_type.name", type: "like" },
            { field: "stock_in_date", type: "like" },
            { field: "status", type: "like" },
            { field: "brand", type: "like" },
            { field: "model", type: "like" },
            { field: "serial_no", type: "like" },
            { field: "specs", type: "like" },
            { field: "vendor", type: "like" },
            { field: "general_no", type: "like" },
            { field: "it_no", type: "like" },
            { field: "t8_code", type: "like" },
            { field: "remarks", type: "like" },
        ],
        //設置欄位
        setColumns() {
            return [
                {title: "id", field: "id", visible: false, width: "20", headerFilter: "input", sorter: "number" },
                {title: "設備類別", field: "equipment_type", width: "80",headerFilter: "list", headerFilterParams: {valuesLookup: true, clearable: true},},
                {title: "入庫日期", field: "stock_in_date", width: "90", headerFilter: "input"},
                {title: "狀態", field: "status", width: "70", headerFilter:"list",
                    headerFilterParams:{
                        values:{
                            "":"全部",
                            available:"在庫",
                            in_use:"領用",
                            in_repair:"維修",
                            retired:"報廢",
                            lost:"遺失",
                        }
                    },
                    formatter: (cell) => {
                        const status = cell.getValue();
                        const label = cell.getRow().getData().status_label; // 從後端取得
                        const color = cell.getRow().getData().status_color; // 從後端取得
                        return `<span class="badge ${color || 'badge-ghost'} badge-sm">${label || '未知'}</span>`;
                    },
                },
                {title: "品牌", field: "brand", width: "60", headerFilter: "list", headerFilterParams: {valuesLookup: true, clearable: true}},
                {title: "型號", field: "model", width: "130", headerFilter: "input",
                    formatter: function (cell) {
                        const value = cell.getValue();
                        if (!value) return '';
                        return `<div style=\"white-space: pre-wrap;\">${value}</div>`;
                    }
                },
                {title: "設備序號", field: "serial_no", width: "120", headerFilter: "input"},
                {title: "規格", field: "specs", width: "180", headerFilter: "input",
                    formatter: function (cell) {
                        const value = cell.getValue();
                        if (!value) return '';
                        return `<div style=\"white-space: pre-wrap;\">${value}</div>`;
                    }
                },
                {title: "廠商", field: "vendor", width: "100", headerFilter: "input",
                    formatter: function (cell) {
                        const rowData = cell.getRow().getData();
                        if (!rowData.vendor_tax_id) return '';
                        return `<div style=\"white-space: pre-wrap;\">${rowData.vendor_tax_id}<br/>${rowData.vendor_name}</div>`;
                    }
                },
                {title: "購買金額", field: "purchase_price", width: "70", headerFilter: "input", hozAlign: "right",
                    formatter: function (cell) {
                        const formattedValue = formatCurrency(cell.getValue());
                        return `<span class="font-semibold">${formattedValue}</span>`;
                    }
                },
                {title: "保固月數", field: "warranty_months", width: "70", headerFilter: "input"},
                {title: "總務編號", field: "general_no", width: "100", headerFilter: "input"},
                {title: "資訊編號", field: "it_no", width: "110", headerFilter: "input"},
                {title: "T8卡片代碼", field: "t8_code", width: "90", headerFilter: "input"},
                {title: "備註", field: "remarks", width: "150", headerFilter: "input",
                    formatter: function (cell) {
                        const value = cell.getValue();
                        if (!value) return '';
                        return `<div style=\"white-space: pre-wrap;\">${value}</div>`;
                    }
                },
                {title: "建立人", field: "created_by", width: "60", headerFilter: "input"},
                {title: "建立時間", field: "created_at", width: "130", headerFilter: "input"},
                {title:"操作", field:"operation", width:"180", headerSort:false,
                    formatter(cell){
                        const rowData = cell.getRow().getData();
                        const isSuperAdmin = auth.roles.includes('超級管理員');
                        let btns = '';
                        if (auth.user.id===rowData.created_id || isSuperAdmin || auth.permissions.includes('menu.1011.edit')) {
                            btns += `<button class="btnZ-accent btnZ-sm" @click="editItem('${rowData.id}')">編輯</button>`;
                            btns += `<button class="btnZ-accent btnZ-sm" @click="assignItem('${rowData.id}')">領用記錄</button>`;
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
            GlobalModal.load(`/admin/equipment/create`, { width: 'auto' });
        },
        editItem(id) {
            GlobalModal.load(`/admin/equipment/${id}/edit`, { width: 'auto' });
        },
        assignItem(id) {
            GlobalModal.load(`/admin/equipment/${id}/assignments`, { width: 'auto' });
        },
        deleteItem(id) {
            this.deleteConfirm(`/admin/equipment/${id}`, {
                title: '確定要刪除嗎？',
            });
        },
    }
}
import { formMixin } from '@/formMixin.js';
import { initMixin } from '@/initMixin.js';
import {formatDate, formatDateTime} from "../formatMixin.js";
window.form = function () {
    return {
        ...formMixin(),
        ...initMixin(),
        generalNoPreview: '',       // 總務編號預覽
        generalNoBreakdown: '',     // 總務編號格式說明
        isLoadingGeneralNo: false,  // 總務編號載入狀態
        itNoPreview: '', // 資訊編號預覽
        itNoBreakdown: '',// 資訊編號格式說明
        isLoadingItNo: false,// 資訊編號載入狀態
        typeCode: '',
        vendorValidation: {
            show: false,
            isValid: false,
            message: ''
        },
        init() {
            this.initData();
            this.initDatePicker();
            const isEditRef = this.$refs.isEdit;
            this.isEdit = isEditRef && isEditRef.value === '1';
            if (this.isEdit) {
                this.id = this.$refs.id.value;
                this.createDetail(`/admin/equipment/${this.id}/phone-numbers/data`, {
                    placeholder: "無資料",
                });
            }
            this.$nextTick(() => {
                // 驗證供應商
                if (this.isEdit && this.$refs.vendor_tax_id && this.$refs.vendor_tax_id.value) {
                    this.validateBizPartner(this.$refs.vendor_tax_id.value);
                }
            });
        },
        setColumns() {
            const self = this;
            return [
                {title: "id", field: "id", visible: false, width: "20", sorter: "number" },
                {title: "狀態", field: "status", width: "40",
                    formatter: function (cell) {
                        const data = cell.getValue();
                        return (data === 'active') ? `<span class="text-success">正常</span>` : '<span>停話</span>';
                    },
                },
                {title: "門號", field: "phone_number", width: "100"},
                {title: "電信業者", field: "telecom_operator", width: "100"},
                {title: "資費方案名稱", field: "plan_name", width: "100"},
                {title: "月租費", field: "monthly_fee", width: "100"},
                {title: "合約起始日", field: "contract_start_date", width: "100"},
                {title: "合約到期日", field: "contract_end_date", width: "100"},
                {title: "備註", field: "remarks", width: "150",
                    formatter: function (cell) {
                        const value = cell.getValue();
                        if (!value) return '';
                        return `<div style=\"white-space: pre-wrap;\">${value}</div>`;
                    }
                },
                {title: "建立人", field: "created_by", width: "60"},
                {title: "建立時間", field: "created_at", width: "130"},
                {title:"操作", field:"operation", width:"120", headerSort:false,
                    formatter(cell){
                        const rowData = cell.getRow().getData();
                        const isSuperAdmin = auth.roles.includes('超級管理員');
                        let btns = '';
                        if (auth.user.id===rowData.created_id || isSuperAdmin || auth.permissions.includes('menu.1011.edit')) {
                            btns += `<button type="button" class="btnZ-accent btnZ-sm" @click="editItem('${rowData.id}')">編輯</button>`;
                        }
                        if (auth.user.id===rowData.created_id || isSuperAdmin || auth.permissions.includes('menu.1011.delete')) {
                            btns += `<button type="button" class="btnZ-error btnZ-sm" @click="deleteItem('${rowData.id}')">刪除</button>`;
                        }
                        return `<div class="btnZ-group">${btns}</div>`;
                    }
                },
            ];
        },
        //新增明細
        addDetail(categoryLabel) {
            console.log(categoryLabel)
            GlobalModal.load(`/admin/equipment/${this.id}/phone-numbers/create`, {
                width: 'auto',
            });
        },
        editItem(id) {
            GlobalModal.load(`/admin/equipment/${this.id}/phone-numbers/${id}/edit`, {
                width: 'auto',
            });
        },
        async deleteItem(id) {
            swalFetch({
                title: '確定要刪除嗎？',
                method: 'DELETE',
                url: `/admin/equipment/${this.id}/phone-numbers/${id}`,
                callback: (data) => {
                    notyf.success(data.message);
                    this.detailTable.replaceData();//更新明細表
                }
            });
        },
        // 定義驗證規則
        rules() {
            return {
                equipment_type_id: [{type: 'required', message: '必填欄位'}],
                general_no: [{type: 'required', message: '必填欄位'}],
                it_no: [{type: 'required', message: '必填欄位'}],
                stock_in_date: [{type: 'required', message: '必填欄位'}],
            };
        },

        /**
         * 更新總務編號預覽
         */
        async updateGeneralNoPreview() {
            const typeSelect = document.querySelector('select[name="equipment_type_id"]');
            const dateInput = document.querySelector('input[name="stock_in_date"]');

            const typeId = typeSelect?.value;
            const stockInDate = dateInput?.value;

            if (!typeId || !stockInDate) {
                this.generalNoPreview = '';
                this.generalNoBreakdown = '';
                return;
            }

            this.isLoadingGeneralNo = true;

            try {
                const response = await fetch(`/admin/equipment/general-no-preview?equipment_type_id=${typeId}&stock_in_date=${stockInDate}`);
                const data = await response.json();

                if (data.success) {
                    this.generalNoPreview = data.general_no;

                    // 組成格式說明
                    const b = data.breakdown;
                    this.generalNoBreakdown = `${b.prefix}(前綴)+${b.typeCode}(類型)+${b.rocYear}(年)+${b.month}(月)+${b.serial}(流水號)`;
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: '錯誤',
                        text: data.message || '無法產生總務編號',
                    });
                    this.generalNoPreview = '';
                }
            } catch (error) {
                console.error('無法取得總務編號:', error);
                Swal.fire({
                    icon: 'error',
                    title: '網路錯誤',
                    text: '無法連接伺服器,請稍後再試',
                });
                this.generalNoPreview = '';
            } finally {
                this.isLoadingGeneralNo = false;
            }
        },

        /**
         * 更新資訊編號預覽
         */
        async updateItNoPreview() {
            const typeSelect = document.querySelector('select[name="equipment_type_id"]');
            const dateInput = document.querySelector('input[name="stock_in_date"]');

            const typeId = typeSelect?.value;
            const stockInDate = dateInput?.value;

            if (!typeId || !stockInDate) {
                this.itNoPreview = '';
                this.itNoBreakdown = '';
                return;
            }
            this.isLoadingItNo = true;
            try {
                const response = await fetch(`/admin/equipment/it-no-preview?equipment_type_id=${typeId}&stock_in_date=${stockInDate}`);
                const data = await response.json();

                if (data.success) {
                    this.itNoPreview = data.it_no;
                    // 組成格式說明
                    const b = data.breakdown;
                    this.itNoBreakdown = `${b.prefix}(前綴)+${b.dateStr}(日期)+${b.serial}(流水號)`;
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: '錯誤',
                        text: data.message || '無法產生資訊編號',
                    });
                    this.itNoPreview = '';
                }
            } catch (error) {
                console.error('產生資訊編號失敗:', error);
                Swal.fire({
                    icon: 'error',
                    title: '網路錯誤',
                    text: '無法連接伺服器,請稍後再試',
                });
                this.itNoPreview = '';
            } finally {
                this.isLoadingItNo = false;
            }
        },
        // 供應商統一編號驗證
        async validateBizPartner(bizPartnerId) {
            console.log(bizPartnerId)
            if (!bizPartnerId) {
                this.vendorValidation = { show: false, isValid: false, message: '' };
                return;
            }

            if (bizPartnerId.length < 5) {
                this.vendorValidation = { show: true, isValid: false, message: '供應商統一編號有誤' };
                return;
            }

            try {
                this.vendorValidation = { show: true, isValid: false, message: '驗證中...' };
                const response = await fetch(`/api/get_biz_partner?biz_partner_id=${bizPartnerId}`, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();

                if (data.exists) {
                    this.vendorValidation = {
                        show: true,
                        isValid: true,
                        message: `<i class="fa-solid fa-circle-check"></i> ${data.vendor_name}`
                    };
                } else {
                    this.vendorValidation = {
                        show: true,
                        isValid: false,
                        message: '<i class="fa-solid fa-circle-xmark"></i> 供應商不存在'
                    };
                }
            } catch (error) {
                this.vendorValidation = {
                    show: true,
                    isValid: false,
                    message: '驗證失敗'
                };
            }
        },
        // 發送表單
        async submit(e) {
            await this.submitForm('/admin/equipment', {
                validation: this.rules(),
            });
        },
    }
}

window.assignments = function () {
    return {
        ...tableMixin(),
        //初始化
        init() {
            this.createDetail(`/admin/equipment/${$detailId}/assignments/data`,{
                placeholder: "無資料",
            });
        },
        //設置欄位
        setColumns() {
            return [
                { title: "使用者", field: "user.name", width: "70" },
                { title: "領用人", field: "assigned_by_user.name", width: "70" },
                { title: "領用時間", field: "assigned_at", width: "100",
                    formatter:function(cell){
                        const formattedValue = formatDate(cell.getValue());
                        return `<span>${formattedValue}</span>`;
                    }
                },
                { title: "領用備註", field: "assignment_remarks", width: "120" },
                { title: "歸還人", field: "returned_by_user.name", width: "70" },
                { title: "歸還時間", field: "returned_at", width: "100",
                    formatter:function(cell){
                        const formattedValue = formatDate(cell.getValue());
                        return `<span>${formattedValue}</span>`;
                    }
                },
                { title: "歸還備註", field: "return_remarks", width: "120" },
            ];
        },
        assign() {
            GlobalModal.load(`/admin/equipment/${$detailId}/assignments/create`, { width: 'auto' });
        },
    }
}
// 新增設備門號明細或是微軟帳號明細
window.detailForm = function () {
    return {
        ...initMixin(),
        ...formMixin(),
        formatDate,
        contract_start_date: '',
        contract_end_date: '',
        init() {
            this.initData();
            this.$nextTick(() => {
                this.initDatePicker();
            });
        },
        //發送表單
        async submit() {
            await this.submitForm(`/admin/equipment/${this.id}/phone-numbers`, {
                afterSuccess: (result) => {
                    const t = Alpine.$data(document.querySelector('[x-data="form()"]'));
                    t.detailTable.replaceData();
                    this.closeModal();
                    notyf.success(result.message);
                }
            });
        },
    }
}
