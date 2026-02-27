//載入Table共用模組
import { tableMixin } from '@/tableMixin.js';
window.app = function () {
    return {
        ...tableMixin(),
        //全域搜尋欄位
        searchFields: [
            {field:"name", type:"like"},
        ],
        //初始化
        init() {
            this.createTable(`/admin/dept/data`,{
                dataTree: true,
                dataTreeStartExpanded: true,
                dataTreeFilter: true,
            });
        },
        //設置欄位
        setColumns() {
            return [
                {title:"部門", field:"dept_name", width:"300", hozAlign:"left", cssClass:"!px-4"},
            ];
        },
    }
}