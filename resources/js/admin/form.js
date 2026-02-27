//載入Table共用模組
import { tableMixin } from '@/tableMixin.js';
window.app = function () {
    return {
        ...tableMixin(),
        //dURL: '/admin/form/data',        
        //全域搜尋欄位
        searchFields: [
            {field:"meeting_name", type:"like"},
        ],
        //初始化
        init() {
            this.createTable(`/admin/form/data`);
        },
        //設置欄位
        setColumns() {
            return [
                {title:"會議名稱", field:"meeting_name", width:"300", headerFilter:"input"},
                /* {title:"會議連結", field:"meeting_link", width:"250", headerFilter:"input"}, */
                {title:"類型", field:"meeting_type", width:"80",
                    headerFilter:"list", headerFilterParams:{
                        values: [
                            {value:1, label:"例會"},
                            {value:2, label:"專案會議"},
                            {value:3, label:"臨時會議"},
                            {value:4, label:"其他"},
                        ], clearable:true
                    },
                    formatter:function(cell){
                        const value = cell.getValue();
                        let label = '';
                        switch(value) {
                            case 1:
                                label = '例會';
                                break;
                            case 2:
                                label = '專案會議';
                                break;
                            case 3:
                                label = '臨時會議';
                                break;
                            case 4:
                                label = '其他';
                                break;
                            default:
                                label = '';
                        }
                        return label;
                    }
                },
                {title:"星期", field:"weekday", width:"100", headerFilter:"list", headerFilterParams:{
                    values: [
                        {value:1, label:"週一"},
                        {value:2, label:"週二"},
                        {value:3, label:"週三"},
                        {value:4, label:"週四"},
                        {value:5, label:"週五"},
                        {value:6, label:"週六"},
                        {value:7, label:"週日"},
                    ], clearable:true
                },
                formatter:function(cell){
                    const value = cell.getValue();
                        let label = '';
                        switch(value) {
                            case 1:
                                label = '週一';
                                break;
                            case 2:
                                label = '週二';
                                break;
                            case 3:
                                label = '週三';
                                break;
                            case 4:
                                label = '週四';
                                break;
                            case 5:
                                label = '週五';
                                break;
                            case 6:
                                label = '週六';
                                break;
                            case 7:
                                label = '週日';
                                break;
                            default:
                                label = '';
                        }
                        return label;
                    }
                },
                {title:"建立人員", field:"created_by", width:"90"},
                /*{title:"建立時間", field:"created_at", width:"130"}, */
                {title:"備註", field:"remark", width:"250", headerFilter:"input",                    
                    formatter:function(cell){
                        const value = cell.getValue();
                        if (!value || value === null || value === undefined) {
                            return '';
                        }                        
                        return `<div style="white-space: pre-wrap;">${value}</div>`;
                    }
                },
                {title:"操作", width:"200", headerSort: false,
                    formatter: function(cell){
                        const rowData = cell.getRow().getData();
                        if(auth.roles.includes('超級管理員')){
                            return `
                                <div class="btnZ-group">
                                    <button class="btnZ-primary" @click="editModal('${rowData.id}')">編輯</button>
                                    <button class="btnZ-accent" @click="openLink('${rowData.id}')">開啟連結</button>
                                    <button class="btnZ-purple" @click="copyLink('${rowData.id}')">複製連結</button>
                                </div>
                            `;
                        } else {                            
                            return `
                                <div class="btnZ-group">
                                    ${(auth.user.id==rowData.created_id || auth.roles.includes('會議管理人') ) ? `<button class="btnZ-primary" @click="editModal('${rowData.id}')">編輯</button>` : ''}
                                    <button class="btnZ-accent" @click="openLink('${rowData.id}')">開啟連結</button>
                                    <button class="btnZ-purple" @click="copyLink('${rowData.id}')">複製連結</button>
                                </div>
                            `;
                        }
                    },
                },
            ];
        },
        //新增
        addModal() {
            GlobalModal.load(`/meeting/create`);
        },
        //編輯
        editModal(id) {
            GlobalModal.load(`/meeting/${id}/edit`);
        },
        //開啟連結
        openLink(id) {
            const rowData = this.table.getRow(id).getData();
            window.open(rowData.meeting_link, '_blank');
        },
        //複製連結
        copyLink(id) {
            const rowData = this.table.getRow(id).getData();
            navigator.clipboard.writeText(rowData.meeting_link).then(() => {
                notyf.success(`連結已複製`);
            });
        }
    }
}


import { formMixin } from '@/formMixin.js';
import { initMixin } from '@/initMixin.js';
window.form = function () {
    return {
        ...formMixin(),
        ...initMixin(),
        init() {
            this.initData();
        },        
        // 定義驗證規則
        rules() {
            return {
                meeting_name: [
                    { type: 'required', message: '必填欄位' },
                ],
                meeting_link: [
                    { type: 'required', message: '必填欄位' },
                ],
            };
        },
        //發送表單
        async submit(e) {
            await this.submitForm('/meeting',{
                validation: this.rules(),
            });
        },
    }
}