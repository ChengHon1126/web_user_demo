//載入Table共用模組
import { tableMixin } from '@/tableMixin.js';
import { formatDate, formatDateTime } from '@/formatMixin.js';
window.app = function () {
    return {
        ...tableMixin(),
        //全域搜尋欄位
        searchFields: [
            {field:"original_user.name", type:"like"},
            {field:"delegate_user.name", type:"like"},
            {field:"reason", type:"like"},
            {field:"is_valid_label", type:"like"},
            {field:"scope_type", type:"like"}, // 新增 scope_type 全域搜尋
        ],
        //初始化
        init() {
            this.createTable(`/admin/delegates/data`);
        },

        //設置欄位
        setColumns() {
            return [
                {title:"被代理人", field:"original_user.name", width:"80", headerFilter:"input"},
                {title:"代理人", field:"delegate_user.name", width:"80", headerFilter:"input"},
                {title:"範圍類型", field:"scope_type", width:"90", headerFilter:"list", headerFilterParams:{values:{"":"全部","all":"全權","menu_sub":"選單","permission":"指定權限","department":"部門主管"}},
                    formatter:function(cell){
                        const v = cell.getValue();
                        const map = { all: '全權', menu_sub: '選單', permission: '指定權限', department: '部門主管' };
                        return map[v] ?? '<span class="text-gray-400">-</span>';
                    }
                },
                {title:"代理範圍", field:"scope_description", width:"360", headerFilter:"input",
                    formatter:function(cell){
                        const value = cell.getValue();
                        if (!value) return '';
                        return `<div style="white-space: pre-wrap;">${value}</div>`;
                    }
                },
                {title:"代理開始日期", field:"start_date", width:"110", headerFilter:"input",
                    formatter: function(cell) { return formatDate(cell.getValue()); }
                },
                {title:"代理結束日期", field:"end_date", width:"110", headerFilter:"input",
                    formatter: function(cell) { const val = cell.getValue(); return val ? formatDate(val) : '<span class="blue">永久代理</span>'; }
                },
                {title:"代理原因", field:"reason", width:"200", headerFilter:"input",
                    formatter:function(cell){ const value = cell.getValue(); if (!value) return ''; return `<div style="white-space: pre-wrap;">${value}</div>`; }
                },
                {title:"是否有效", field:"is_valid_label", width:"80", headerFilter:"list", headerFilterParams:{values:{"":"全部","有效":"有效","無效":"無效"}},
                    formatter:function(cell){ const v = cell.getValue(); return v === '有效' ? '<span class="text-green-600">有效</span>' : '<span class="text-gray-500">無效</span>'; }
                },
                {title:"新增人", field:"created_by.name", width:"90"},
                {title:"新增時間", field:"updated_at", width:"150",
                    formatter: function (cell) {
                        const value = cell.getValue();
                        return value ? formatDateTime(value, false) : "";
                    },
                },
                {title:"最後更新人", field:"updated_by.name", width:"90"},
                {title:"更新時間", field:"updated_at", width:"150",
                    formatter: function (cell) {
                        const value = cell.getValue();
                        return value ? formatDateTime(value, false) : "";
                    },
                },
                {title:"操作", width:"110", headerSort: false,
                    formatter: function(cell){
                        const rowData = cell.getRow().getData();
                        return `
                            <div class="btnZ-group">
                                <button class="btnZ-primary" @click="editModal('${rowData.id}')">編輯</button>
                                <button class="btnZ-error" @click="handleDelete('${rowData.id}')">刪除</button>
                            </div>
                        `;
                    },
                },
            ];
        },
        //新增
        addModal() {
            GlobalModal.load(`/admin/delegates/create`);
        },
        //編輯
        editModal(id) {
            GlobalModal.load(`/admin/delegates/${id}/edit`);
        },
        //刪除 (軟刪除)
        handleDelete(id) {
            this.deleteConfirm(`/admin/delegates/${id}`, {
                title: '確定要刪除這筆代理嗎？',
                text: '此操作為軟刪除，資料可於資料庫恢復，但前台列表將不再顯示。'
            });
        },
        mounted() {
            // 綁定 是否有效 headerFilter 與後端參數同步
            const colValid = this.table.getColumn('is_valid_label');
            if (colValid) {
                const headerFilterElement = colValid.getElement().querySelector('select');
                if (headerFilterElement) {
                    headerFilterElement.addEventListener('change', (e) => {
                        const val = e.target.value;
                        if (val === '有效') {
                            this.ajaxParamsPlus.is_valid = '1';
                        } else if (val === '無效') {
                            this.ajaxParamsPlus.is_valid = '0';
                        } else {
                            delete this.ajaxParamsPlus.is_valid;
                        }
                        this.refreshTable();
                    });
                }
            }
            // 範圍類型前端過濾 (不影響後端，目前 scope_type 已在回傳資料中)
            const colScopeType = this.table.getColumn('scope_type');
            if (colScopeType) {
                const scopeFilterEl = colScopeType.getElement().querySelector('select');
                if (scopeFilterEl) {
                    scopeFilterEl.addEventListener('change', () => {
                        // Tabulator 會自動執行 headerFilter，不需要額外 ajax 參數
                    });
                }
            }
        },
    }
}

import { formMixin } from '@/formMixin.js';
import { initMixin } from '@/initMixin.js';

window.form = function (initialScopeType = 'all', initialPermissions = []) {
    return {
        ...formMixin(),
        ...initMixin(),

        // 範圍類型從參數初始化
        scopeType: initialScopeType,
        // 權限列表
        permissions: initialPermissions.length > 0 ? initialPermissions.map(p => ({ name: p })) : [{ name: '' }],

        init() {
            this.initData();
            this.initDatePicker();

            this.$nextTick(() => {
                setTimeout(() => {
                    this.initSelects();
                }, 100);
            });
        },

        initSelects() {
            const originalUserSelect = document.querySelector('select[name="original_user_id"]');
            if (originalUserSelect && !originalUserSelect.tomselect) {
                originalUserSelect.tomselect = new TomSelect(originalUserSelect, {
                    create: false,
                    sortField: 'text',
                    placeholder: '請選擇被代理人',
                });
            }

            const delegateUserSelect = document.querySelector('select[name="delegate_user_id"]');
            if (delegateUserSelect && !delegateUserSelect.tomselect) {
                delegateUserSelect.tomselect = new TomSelect(delegateUserSelect, {
                    create: false,
                    sortField: 'text',
                    placeholder: '請選擇代理人',
                });
            }

            const menuSelect = document.querySelector('select[name="menu_sub_ids[]"]');
            if (menuSelect && !menuSelect.tomselect) {
                menuSelect.tomselect = new TomSelect(menuSelect, {
                    plugins: ['remove_button'],
                    placeholder: '請選擇代理功能',
                });
            }

            const departmentSelect = document.querySelector('select[name="department_ids[]"]');
            if (departmentSelect && !departmentSelect.tomselect) {
                departmentSelect.tomselect = new TomSelect(departmentSelect, {
                    plugins: ['remove_button'],
                    placeholder: '請選擇部門',
                });
            }
        },

        addPermission() {
            this.permissions.push({ name: '' });
        },

        removePermission(index) {
            if (this.permissions.length > 1) {
                this.permissions.splice(index, 1);
            }
        },

        // 定義驗證規則
        rules() {
            const baseRules = {
                original_user_id: [
                    { type: 'required', message: '請選擇被代理人' },
                ],
                delegate_user_id: [
                    { type: 'required', message: '請選擇代理人' },
                ],
                start_date: [
                    { type: 'required', message: '請選擇代理開始日期' },
                ],
                reason: [
                    { type: 'required', message: '請填寫代理原因' },
                ],
                scope_type: [
                    { type: 'required', message: '請選擇代理範圍類型' },
                ],
            };

            if (this.scopeType === 'menu_sub') {
                baseRules.menu_sub_ids = [
                    {
                        type: 'custom',
                        validator: () => {
                            const el = document.querySelector('select[name="menu_sub_ids[]"]');
                            if (!el) return false;
                            const values = el.tomselect ? el.tomselect.getValue() : Array.from(el.selectedOptions).map(o => o.value);
                            return values.length > 0;
                        },
                        message: '請至少選擇一個代理功能'
                    },
                ];
            }

            if (this.scopeType === 'permission') {
                baseRules.permission_names = [
                    {
                        type: 'custom',
                        validator: () => this.permissions.filter(p => p.name && p.name.trim() !== '').length > 0,
                        message: '請至少輸入一個權限名稱'
                    },
                ];
            }

            if (this.scopeType === 'department') {
                baseRules.department_ids = [
                    {
                        type: 'custom',
                        validator: () => {
                            const el = document.querySelector('select[name="department_ids[]"]');
                            if (!el) return false;
                            const values = el.tomselect ? el.tomselect.getValue() : Array.from(el.selectedOptions).map(o => o.value);
                            return values.length > 0;
                        },
                        message: '請至少選擇一個部門'
                    },
                ];
            }

            return baseRules;
        },

        // 自定義驗證：代理人不能和被代理人相同
        validateDifferentUsers() {
            const form = document.querySelector('form[x-data="form()"]');
            const originalUserId = form.querySelector('select[name="original_user_id"]').value;
            const delegateUserId = form.querySelector('select[name="delegate_user_id"]').value;

            if (originalUserId && delegateUserId && originalUserId === delegateUserId) {
                return {
                    isValid: false,
                    message: '被代理人和代理人不能是同一人'
                };
            }

            return { isValid: true };
        },

        // 自定義驗證：結束日期不能早於開始日期
        validateDateRange() {
            const form = document.querySelector('form[x-data="form()"]');
            const startDate = form.querySelector('input[name="start_date"]').value;
            const endDate = form.querySelector('input[name="end_date"]').value;

            if (startDate && endDate && new Date(endDate) < new Date(startDate)) {
                return {
                    isValid: false,
                    message: '代理結束日期不能早於開始日期'
                };
            }

            return { isValid: true };
        },

        //發送表單
        async submit() {
            const form = document.querySelector('form[x-data^="form("]');
            const idInput = form.querySelector('input[name="id"]');
            const isEdit = idInput && idInput.value;
            let url = '/admin/delegates';
            let method = 'POST';
            if (isEdit) {
                url = `/admin/delegates/${idInput.value}`;
                method = 'PUT';
            }
            await this.submitForm(url, { method, keepUrl: true });
        },
    }
}
