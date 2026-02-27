//載入Table共用模組
import { tableMixin } from '@/tableMixin.js';
import { formMixin } from '@/formMixin.js';
import { initMixin } from '@/initMixin.js';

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
            this.createTable(`/admin/announcement/data`);
        },
        //設置欄位
        setColumns() {
            return [
                {title:"置頂", field:"is_pinned", width:"50", headerFilter:"list", headerFilterParams:{values:{"":"全部",true:"是",false:"否"}},
                    formatter:(cell) =>  (cell.getValue()) === true ? '<i class="orange fa-solid fa-thumbtack"></i>' : ''
                },
                {title:"主旨", field:"title", width:"400", headerFilter:"input"},
                {title:"類別", field:"type_name", width:"100", headerFilter:"input"},
                {title:"狀態", field:"status_text", width:"70", headerFilter:"input",
                    formatter: function (cell) {
                        const data = cell.getValue();
                        if (data=='草稿') {
                            return '<div class="orange">草稿</div>';
                        }else if (data=='發布') {
                            return '<div class="green">發布</div>';
                        }else if (data=='已下架') {
                            return '<div class="gray">已下架</div>';
                        }
                    }
                },
                {title:"流程狀態", field:"approval_status", width:"70", headerFilter:"input",
                    formatter: function (cell) {
                        const data = cell.getValue();
                        if (data=='草稿') {
                            return '<div class="orange">草稿</div>';
                        }else if (data=='駁回') {
                            return '<div class="gray">駁回</div>';
                        }else if (data=='審核中') {
                            return '<div class="blue2">審核中</div>';
                        }else if (data=='已通過') {
                            return '<div class="green">已通過</div>';
                        }else{
                            return '<div class="">'+data+'</div>';
                        }
                    }
                },
                {title:"強制閱讀", field:"is_forced_read", width:"70", headerFilter:"input",
                    formatter: function (cell) {
                        const data = cell.getValue();
                        return (data) ? '<i class="fa-solid fa-check"></i>' : '';
                    },
                    headerFilter: "list", headerFilterParams: {
                        values: [
                            { value: "1", label: "是" },
                            { value: "0", label: "否" },
                        ], clearable: true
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
                        if (auth.user.id===rowData.created_id || isSuperAdmin || auth.permissions.includes('menu.1013.edit')) {
                            btns += `<button class="btnZ-accent btnZ-sm" @click="editItem('${rowData.id}')">編輯</button>`;
                        }
                        if (auth.user.id===rowData.created_id || isSuperAdmin || auth.permissions.includes('menu.1013.delete')) {
                            btns += `<button class="btnZ-error btnZ-sm" @click="deleteItem('${rowData.id}')">刪除</button>`;
                        }
                        btns += `<button class="btnZ-purple btnZ-sm" @click="readItem('${rowData.id}')">明細</button>`;
                        return `<div class="btnZ-group">${btns}</div>`;
                    }
                },
            ];
        },
        //新增
        addModal() {
            GlobalModal.load(`/admin/announcement/create`, {
                width: '700px',
                closeOnBackdrop: false,
            });
        },
        editItem(id) {
            GlobalModal.load(`/admin/announcement/${id}/edit`, {
                width: '700px',
                closeOnBackdrop: false,
            });
        },
        readItem(id) {
            GlobalModal.load(`/admin/announcement/read/${id}`, {
                width: 'auto',
            });
        },
        //刪除
        deleteItem(id) {
            this.deleteConfirm(`/admin/announcement/${id}`, {
                title: '確定要刪除嗎？',
                text: '刪除後無法復原！'
            });
        },
    }
}

window.form = function () {
    return {
        ...formMixin(),
        ...initMixin(),
        isAll: true,
        init() {
            this.initData();
            if (this.isEdit) {
                this.isAll = $formData.isAll;
            }
            this.$nextTick(() => {
                this.initDatePicker({
                    enableTime: true,
                    dateFormat: "Y-m-d H:i",
                },'.datetimepicker');
                this.initFilePond();
                this.initQuillEditor();
                //this.initTiptapEditor('.editor');
            });
        },
        // 定義驗證規則
        rules() {
            return {
                title: [
                    { type: 'required', message: '必填欄位' },
                ],
                type_id: [
                    { type: 'required', message: '必填欄位' },
                ],
            };
        },
        //發送表單
        async submit(e) {
            // 驗證內容或附件至少要有一個
            const contentInput = this.$root.querySelector('input[name="content"]');
            const htmlContent = contentInput?.value || '';
            const textContent = htmlContent.replace(/<[^>]*>/g, '').trim();
            const hasFiles = this.validateFilePond('attachments[]', false); // 不顯示 notyf 訊息
            if (!textContent && !hasFiles) {
                notyf.error('內容或附件至少需填寫其中一項');
                return;
            }

            // ✅ 驗證 2: 發布對象檢查
            if (!this.isAll) {
                // 檢查是否至少選擇一個角色或公司
                const targetRoles = this.$refs.targetRoles.tomselect.getValue().length;
                const targetDeparts = this.$refs.targetDeparts.tomselect.getValue().length;
                /* const excludeRoles = this.$refs.excludeRoles;
                const excludeDeparts = this.$refs.excludeDeparts; */

                const totalSelected = targetRoles + targetDeparts;
                /* dd(targetRoles, targetDeparts);
                debugger; */
                
                if (totalSelected == 0) {
                    notyf.error('至少選擇一個發布對象');
                    return;
                }
            } else {
                console.log('📢 發布對象: 全體員工');
            }
            
            await this.submitForm('/admin/announcement',{
                validation: this.rules(),
            });
        },
    }
}


window.detail = function () {
    return {
        ...tableMixin(),
        //初始化
        init() {
            this.createDetail(`/admin/announcement/read/${$detailId}/data`, {
                placeholder: "無資料",
                initialSort: [
                    { column: "created_at", dir: "desc" },
                ],
            });
        },
        //設置欄位
        setColumns() {
            return [
                { title: "閱讀人員", field: "user_name", width: "150", headerFilter:"input",
                    formatter: (cell) => {
                        const row = cell.getRow().getData();
                        return `<div>${row.user_name}<span class="gray2">(${row.account_id})</span></div>`;
                    }
                },
                { title: "閱讀時間", field: "read_at", width: "150" },
                { title: "確認時間", field: "acknowledged_at", width: "150" },
                { title: "閱讀時長", field: "read_seconds", width: "80", sorter:"number",
                    formatter: (cell) => {
                        const row = cell.getRow().getData();
                         return row.reading_duration;
                    },
                        
                        // 格式化顯示
                    /* formatter: (cell) => {
                        const row = cell.getRow().getData();
                        const readAt = row.read_at;
                        const acknowledgedAt = row.acknowledged_at;
                        
                        // 如果任一時間為空,返回空字串
                        if (!readAt || !acknowledgedAt) {
                            return '';
                        }
                        
                        // 計算時間差(毫秒)
                        const diff = new Date(acknowledgedAt) - new Date(readAt);
                        const seconds = Math.floor(diff / 1000);
                        
                        // 格式化顯示
                        if (seconds < 60) {
                            return `${seconds}秒`;
                        } else if (seconds < 3600) {
                            const minutes = Math.floor(seconds / 60);
                            const remainSeconds = seconds % 60;
                            return remainSeconds > 0 
                                ? `${minutes}分${remainSeconds}秒` 
                                : `${minutes}分`;
                        } else {
                            const hours = Math.floor(seconds / 3600);
                            const minutes = Math.floor((seconds % 3600) / 60);
                            return minutes > 0 
                                ? `${hours}小時${minutes}分` 
                                : `${hours}小時`;
                        }
                    } */
                 },
                { title: "IP 位址", field: "ip_address", width: "120" },
            ];
        },
    }
}