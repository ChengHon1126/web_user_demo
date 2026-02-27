//載入Table共用模組
import { tableMixin } from '@/tableMixin.js';
window.app = function () {
    return {
        ...tableMixin(),
        //全域搜尋欄位
        searchFields: [
            { field: "account_id", type: "like" }, //工號
            { field: "person_name", type: "like" }, //姓名
            { field: "dept_name", type: "like" },   //部門
            { field: "post_name", type: "like" },   //職稱
            { field: "roles_str", type: "like" },   //角色權限
        ],
        //初始化
        init() {
            this.createTable(`/admin/users/data`, {
                initialSort: [
                    //{column:"account_id", dir:"asc"}, // 預設按工號排序
                ],
            });
            this.$nextTick(() => {
                //初始化為在職
                this.table.setHeaderFilterValue("dimission_date", "active");
            });
        },
        //設置欄位
        setColumns() {
            const admin = window.auth.roles.includes('超級管理員');
            return [
                { title: "工號", field: "account_id", width: "60", headerFilter: "input" },
                { title: "姓名", field: "person_name", width: "70", headerFilter: "input" },
                {
                    title: "性別", field: "sex", width: "50",
                    headerFilter: "list", headerFilterParams: {
                        values: [
                            { value: 0, label: "男" },
                            { value: 1, label: "女" }
                        ], clearable: true
                    },
                    formatter: function (cell) {
                        const val = cell.getValue();
                        if (val == 1) {
                            return '<i class="fa-solid fa-user red2"></i>';
                        } else {
                            return '<i class="fa-solid fa-user blue2"></i>';
                        }
                    }
                },
                { title: "部門", field: "dept_name", width: "120", headerFilter: "input", sorter: "string" },
                { title: "職稱", field: "post_name", width: "120", headerFilter: "input", sorter: "string" },
                {
                    title: "角色權限", field: "roles", width: "200", headerFilter: "input", sorter: "string",
                    formatter: function (cell) {
                        const rowData = cell.getRow().getData();
                        if (rowData.roles) {
                            let dept = rowData.dept_name || '';
                            dept = dept.replace(/^(北區|桃竹|中區|嘉南|高屏|宜花|中南區|南區)/, '');
                            return Object.entries(rowData.roles).map(([id, name]) => {
                                // 1. 完全符合部門-職稱 2. 沒有-且等於職稱 3. 超級管理員
                                const correctRole = `${dept}-${rowData.post_name}`;
                                if (name === correctRole || (!name.includes('-') && name === rowData.post_name) || name === '超級管理員') {
                                    return `<span class="xblue" @click="permissionModal('${id}')">${name}</span>`;
                                } else {
                                    return `<span class="red xblue" @click="permissionModal('${id}')">${name}</span>`;
                                }
                            }).join(', ');
                        } else {
                            return '';
                        }
                    }
                },
                { title: "所屬<br>地區", field: "area_name", width: "65", sorter: "string", headerWordWrap: true, headerFilter: "list", headerFilterParams: { valuesLookup: true, clearable: true } },
                { title: "地區權限", field: "areas", width: "100", sorter: "string", headerFilter: "list", headerFilterParams: { valuesLookup: true, clearable: true } },
                {
                    title: "直屬上司", field: "leader", width: "65", sorter: "string", headerFilter: "input",
                    formatter: function (cell) {
                        const leader = cell.getValue();
                        if (!leader) return '';

                        const isDimissioned = leader.dimission_date !== null;
                        const badge = isDimissioned
                            ? '<span class="badge badge-error ft12 px-1 h-5">離</span>'
                            : '';
                        if (isDimissioned) {
                            return `<span class="red" title="已離職">${leader.name} ${badge}</span>`;
                        }
                        return `${leader.name} ${badge}`;
                    }
                },
                {
                    title: "營業<br>人員", field: "is_sales", width: "45", sorter: "string", headerWordWrap: true,
                    headerFilter: "list", headerFilterParams: {
                        values: [
                            { value: 1, label: "是" },
                            { value: 0, label: "否" }
                        ], clearable: true
                    },
                    formatter: function (cell) {
                        const val = cell.getValue();
                        if (val == 1) {
                            return '<i class="fa-solid fa-check"></i>';
                        }
                    }
                },
                {
                    title: "工勘<br>人員", field: "is_warehouse", width: "45", sorter: "string", headerWordWrap: true,
                    headerFilter: "list", headerFilterParams: {
                        values: [
                            { value: 1, label: "是" },
                            { value: 0, label: "否" }
                        ], clearable: true
                    },
                    formatter: function (cell) {
                        const val = cell.getValue();
                        if (val == 1) {
                            return '<i class="fa-solid fa-check"></i>';
                        }
                    }
                },
                {
                    title: "工事<br>組長", field: "is_surveyor", width: "45", sorter: "string", headerWordWrap: true,
                    headerFilter: "list", headerFilterParams: {
                        values: [
                            { value: 1, label: "是" },
                            { value: 0, label: "否" }
                        ], clearable: true
                    },
                    formatter: function (cell) {
                        const val = cell.getValue();
                        if (val == 1) {
                            return '<i class="fa-solid fa-check"></i>';
                        }
                    }
                },
                {
                    title: "維保<br>人員", field: "is_maintenance", width: "45", sorter: "string", headerWordWrap: true,
                    headerFilter: "list", headerFilterParams: {
                        values: [
                            { value: 1, label: "是" },
                            { value: 0, label: "否" }
                        ], clearable: true
                    },
                    formatter: function (cell) {
                        const val = cell.getValue();
                        if (val == 1) {
                            return '<i class="fa-solid fa-check"></i>';
                        }
                    }
                },
                { title: "維修<br>組別", field: "", width: "45", sorter: "string", headerWordWrap: true },
                {
                    title: "是否建檔", field: "is_create", width: "90",
                    headerFilter: "list", headerFilterParams: {
                        values: [
                            { value: 1, label: "已建檔" },
                            { value: 0, label: "未建檔" }
                        ], clearable: true
                    },
                    formatter: function (cell) {
                        const rowData = cell.getRow().getData();
                        const val = cell.getValue();
                        if (rowData.is_external) return '<span class="gray">外部人員</span>';
                        if (val == 1) {
                            return '<span class="green">已建檔</span>';
                        } else {
                            return `<span class="red">未建檔</span><button type="button" class="btnZ-primary ml-1" @click="addModal('${rowData.account_id}')">新增</button>`;
                        }
                    }
                },
                {
                    title: "離職<br>日期", field: "dimission_date", width: "55", headerWordWrap: true,
                    headerFilter: "list", headerFilterParams: {
                        values: [
                            { value: "", label: "　" },
                            { value: "active", label: "在職" },
                            { value: "resigned", label: "離職" }
                        ], clearable: true
                    },
                    headerFilterFunc: function (headerValue, rowValue, rowData) {
                        if (headerValue === "") return true;
                        if (headerValue === "active") {
                            return !rowValue || rowValue === "0" || rowValue === 0;
                        }
                        if (headerValue === "resigned") {
                            return rowValue && rowValue !== "0" && rowValue !== 0;
                        }
                        return true;
                    },
                    formatter: function (cell) {
                        const rowData = cell.getRow().getData();
                        const val = cell.getValue();
                        if (rowData.is_external) return '<span class="gray">外部人員</span>';
                        if (!val || val === "0" || val === 0) {
                            return '<span class="green">在職</span>';
                        } else {
                            // 將20250228轉成2025/02/28
                            const str = val.toString();
                            if (str.length === 8) {
                                const y = str.substring(0, 4);
                                const m = str.substring(4, 6);
                                const d = str.substring(6, 8);
                                return `<span class="red">${y}/${m}/${d}</span>`;
                            }
                            return `<span class="red">${val}</span>`;
                        }
                    }
                },
                { title: "最後更新人", field: "updated_by", width: "90" },
                { title: "更新時間", field: "updated_at", width: "130" },
                {
                    title: "操作", width: "150", headerSort: false,
                    formatter: function (cell) {
                        const rowData = cell.getRow().getData();
                        if (admin) {
                            return `
                                <div class="btnZ-group">
                                    <!--<button class="btnZ-neutral" @click="permission('${rowData.account_id}')">特定權限</button>-->
                                    <button class="btnZ-primary" @click="editModal('${rowData.account_id}')">編輯</button>
                                    <button class="btnZ-warning" @click="impersonate('${rowData.account_id}')">模擬</button>
                                    <button class="btnZ-error" @click="deleteData('${rowData.account_id}')">刪除</button>
                                </div>
                            `;
                        } else {
                            return '';
                        }
                    },
                },
            ];
        },
        //新增
        addModal(id) {
            GlobalModal.load(`/admin/users/create/${id}`);
        },
        //編輯
        editModal(id) {
            GlobalModal.load(`/admin/users/${id}/edit`,{
                width: '800px'
            });
        },
        //模擬
        impersonate(id) {
            fetch(`/admin/users/${id}/impersonate`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Content-Type': 'application/json'
                }
            })
                .then(response => {
                    if (response.ok) {
                        /* window.history.pushState(null, '', window.location.href);
                        window.history.go(-(window.history.length - 1)); */
                        location.href = '/dashboard'; // 重定向到管理後台
                    } else {
                        console.error('模擬登入失敗');
                    }
                })
                .catch(error => console.error('錯誤:', error));
        },
        //編輯角色權限
        permissionModal(id) {
            GlobalModal.load(`/admin/roles/${id}/permissions`, {
                width: '80dvw'
            });
        },
        createUser() {
            GlobalModal.load(`/admin/users/create/0`, {
                width: 'auto'
            });
        },
        deleteData(id) {
            this.deleteConfirm(`/admin/users/${id}`, {
                title: '確定要刪除嗎？',
                text: '刪除後無法復原！'
            });
        },
        // deleteData(id) {
        //     Swal.fire({
        //         icon: 'warning',
        //         title: '確認刪除',
        //         text: `確定要刪除帳號 ${id} 嗎?`,
        //         showCancelButton: true,
        //         confirmButtonText: '確定刪除',
        //         cancelButtonText: '取消',
        //         confirmButtonColor: '#d33',
        //     }).then((result) => {
        //         if (!result.isConfirmed) return;  // 按取消就停止

        //         fetch(`/admin/users/${id}`, {
        //             method: 'DELETE',
        //             headers: {
        //                 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
        //                 'Content-Type': 'application/json'
        //             }
        //         })
        //         .then(response => {
        //             if (response.success == true) {
        //                 this.table.replaceData();
        //             } else {
        //                 console.error('刪除失敗');
        //             }
        //         })
        //         .catch(error => console.error('錯誤:', error));
        //     });
        // }
    }
}


import { formMixin } from '@/formMixin.js';
window.form = function () {
    return {
        ...formMixin(),
        init() {
            this.initData();
        },
        //發送表單
        async submit(e) {
            await this.submitForm('/admin/users');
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

window.createUserForm = function () {
    return {
        ...formMixin(),
        init() {
            this.initData();
        },
        //發送表單
        async submit() {
            await this.submitForm(`/admin/users/create/user`, {
                method: 'POST',
            });
        },
    }
}
