//簽核流程
import { createApp, ref, onMounted, markRaw } from 'vue';
import { VueFlow, useVueFlow } from '@vue-flow/core'
import { Background } from '@vue-flow/background'
import StartNode from '@/components/nodes/StartNode.vue'
import EndNode from '@/components/nodes/EndNode.vue'
import SingleNode from '@/components/nodes/SingleNode.vue'
import GroupNode from '@/components/nodes/GroupNode.vue'
import HexNode from '@/components/nodes/HexNode.vue'
import DiamondNode from '@/components/nodes/DiamondNode.vue'
import SmartEdge from '@/components/nodes/SmartEdge.vue'
export function flowMixin() {
    return {
        requestUuid: window.flow.uuid,
        currentStep: window.flow.currentStep,
        flowDefinition: window.flow.definition,
        flowScroll: window.flow.scroll || false,
        flowSlugs: window.flow.slugs || [],
        backType: 1, //退回類型 1返回我 2按順序流轉
        isCreate: window.isCreate,
        isStart: window.isStart,
        approvalAction: null,
        approvalComment: '',
        specName: '',
        specNameLabel: '',
        createUrl: null,
        requireDetails: false,//是否需要明細
        mainData: {}, //主表資料
        detailItems: [],
        customInitCallback: null, //自定義初始化回調
        customSubmitValidation: null, // 自定義提交前驗證函式
        customDetailCallback: null,//自定義明細處理函式
        customDeleteCallback: null,//自定義刪除回調 
        // 全選和刪除功能
        selectAll: false,
        selectedRows: [],
        syncAllDates: false,// 同步所有日期的開關
        submitAction: null,

        comment_attachments: [],
        backToStepId: '',
        backType: 1,
        user: '',
        users: [],
        autoClose : JSON.parse(localStorage.getItem('flowAutoClose') || 'false'),
        //初始化流程圖
        initFlow(options = {}) {
            // 如果沒有流程定義，直接返回
            if (!this.flowDefinition) {
                console.warn('No flow definition found, skipping flow initialization');
                return;
            }
            const me = this;
            const vueApp = createApp({
                setup() {
                    const { fromObject, updateNode, getNodes } = useVueFlow();
                    const scroll = ref(me.flowScroll);
                    const drag = ref(me.flowScroll);
                    const nodeTypes = {
                        startNode: markRaw(StartNode),
                        endNode: markRaw(EndNode),
                        singleNode: markRaw(SingleNode),
                        groupNode: markRaw(GroupNode),
                        hexNode: markRaw(HexNode),
                        diamondNode: markRaw(DiamondNode),
                    };                    
                    const edgeTypes = {
                        smartEdge: markRaw(SmartEdge),
                    };
                    //console.log(me.flowSlugs);
                    //計算前面的節點
                    /* function getFinishedSteps(nodes, edges, currentStep) {
                        const finished = [];
                        const visited = new Set();
                        let current = nodes.find(node => node.type === 'startNode')?.id;
                        while (current && current !== currentStep && !visited.has(current)) {
                            visited.add(current);
                            finished.push(current);
                            // 找下一個節點
                            const nextEdge = edges.find(e => e.source === current);
                            current = nextEdge ? nextEdge.target : null;
                        }
                        return finished;
                    } */

                    function getFinishedSteps(nodes, edges, currentStep) {
                        const finished = [];
                        const visited = new Set();
                        let found = false;

                        function dfs(nodeId) {
                            if (visited.has(nodeId) || found) return;
                            visited.add(nodeId);
                            finished.push(nodeId);
                            if (nodeId === currentStep) {
                                found = true;
                                return;
                            }
                            // 找所有出口
                            edges.filter(e => e.source === nodeId).forEach(e => {
                                dfs(e.target);
                            });
                            if (!found) finished.pop(); // 如果這條路徑沒找到 currentStep，移除
                        }

                        const startNode = nodes.find(node => node.type === 'startNode')?.id;
                        if (startNode) dfs(startNode);
                        return finished;
                    }

                    // 設置節點為 active 狀態的方法
                    const initializeNodeStates = () => {
                        const nodes = getNodes.value;
                        const edges = me.flowDefinition.edges;
                        const currentStep = me.currentStep;
                        const finishedSteps = getFinishedSteps(nodes, edges, currentStep);
                        
                        if (!currentStep){
                            notyf.error('未設置當前節點');
                            return;
                        };
                        
                        const currentNodeIndex = nodes.findIndex(node => node.id === currentStep);
                        
                        if (currentNodeIndex === -1) return;
                        
                        nodes.forEach((node, index) => {
                            let nodeClass = '';
                            if (node.id === currentStep) {
                                nodeClass = 'node-now';
                            } else if (finishedSteps.includes(node.id)) {
                                nodeClass = 'node-finish';
                            }
                            // 如果有在 flowSlugs 裡，額外加上 node-done
                            if (me.flowSlugs.includes(node.id)) {
                                nodeClass += (nodeClass ? ' ' : '') + 'node-done';
                            }
                            if (nodeClass) {
                                updateNode(node.id, {
                                    class: nodeClass,
                                });
                            }
                        });
                    };


                    onMounted(() => {
                        fromObject(me.flowDefinition);
                        initializeNodeStates();
                    });
                    return { nodeTypes, edgeTypes, scroll, drag };
                },
                template: `
                    <VueFlow 
                        style="width:100%;height:100%"
                        :apply-default="false"
                        :pan-on-drag="drag"
                        :zoom-on-scroll="scroll"
                        :zoom-on-double-click="false"
                        :auto-pan-on-connect="false"
                        :auto-pan-on-node-drag="false"
                        :nodes-connectable="false"
                        :edges-connectable="false"
                        :node-types="nodeTypes"
                        :edge-types="edgeTypes"
                    >
                        <Background variant="lines" gap="20" color="#eee" />
                    </VueFlow>
                `
            });
            vueApp.component('VueFlow', VueFlow);
            vueApp.component('Background', Background);
            vueApp.component('HexNode', HexNode);
            vueApp.component('DiamondNode', DiamondNode);
            vueApp.mount(this.$refs.flow); 
            window.vueApp = this.vueApp;
            
            const column = this.$refs.specField?.value;
            if (column) {
                this.specSelect(column);
            }
        },
        //自動增高
        autoResizeTextarea(el) {
            if (!el) return;
            const resize = () => {
                el.style.height = 'auto';
                el.style.height = (el.scrollHeight + 8) + 'px';
            };
            el.addEventListener('input', resize);
            resize(); // 初始化一次
        },
        //取得本頁草稿儲存的 key
        getStorageKey() {
            const path = window.location.pathname;
            const params = new URLSearchParams(window.location.search);
            
            // 將重要的參數加入 key (例如: contractno, id 等)
            const keyParams = [];
            const importantParams = ['contractno', 'id', 'uuid', 'no']; // 可根據需求調整
            
            importantParams.forEach(param => {
                const value = params.get(param);
                if (value) {
                    keyParams.push(`${param}_${value}`);
                }
            });
            
            // 組合 path + params 成為唯一 key
            const pathKey = path.replace(/\//g, '_');
            const fullKey = keyParams.length > 0 
                ? `approval_draft_${pathKey}_${keyParams.join('_')}`
                : `approval_draft_${pathKey}`;
            
            return fullKey;
        },
        // 儲存草稿到 localStorage
        saveDraft() {
            if (!this.isCreate) return; // 只有新建時才儲存草稿
            
            const draftData = {
                mainData: this.mainData,
                detailItems: this.detailItems,
                timestamp: new Date().toISOString()
            };
            
            try {
                localStorage.setItem(this.getStorageKey(), JSON.stringify(draftData));
            } catch (e) {
                console.warn('儲存草稿失敗:', e);
            }
        },
        // 載入草稿
        loadDraft() {
            if (!this.isCreate) return null; // 只有新建時才載入草稿
            
            try {
                const stored = localStorage.getItem(this.getStorageKey());
                return stored ? JSON.parse(stored) : null;
            } catch (e) {
                console.warn('載入草稿失敗:', e);
                return null;
            }
        },        
        // 清除草稿
        clearDraft() {
            localStorage.removeItem(this.getStorageKey());
        },
        //初始化基礎功能
        initBase() {
            window.flowAutoClose = this.autoClose;
            this.mainData = window.mainData || {};
            this.options = window.options || {};
            this.others = window.others || {};

            // 載入草稿 (如果是新建且沒有後端資料)
            if (this.isCreate /* && Object.keys(this.mainData).length === 0 */) {
                const draft = this.loadDraft();
                if (draft) {
                    // 詢問是否恢復草稿
                    Swal.fire({
                        title: '發現草稿',
                        text: `上次編輯時間: ${new Date(draft.timestamp).toLocaleString()}`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: '恢復草稿',
                        cancelButtonText: '重新填寫',
                        confirmButtonColor: '#3085d6',
                        cancelButtonColor: '#d33'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            this.mainData = draft.mainData;
                            this.detailItems = draft.detailItems;
                            this.$nextTick(() => {
                                this.initDatePicker();
                                this.initSelect(); // 重新初始化 TomSelect
                                this.initFilePond();
                                
                                if (typeof this.customInitCallback === 'function') {
                                    this.customInitCallback();
                                }
                            });
                            notyf.success('已恢復草稿');
                        } else {
                            this.clearDraft();
                        }
                    });
                }
            }


            if(this.isCreate){
                if(window.detailItems && window.detailItems.length > 0){
                    this.detailItems = window.detailItems;
                }else if (this.requireDetails) {
                    this.detailItems = [this.createEmptyDetail()];
                }
            }else{
                this.detailItems = window.detailItems || [];
            }

            
            // 監聽資料變化自動儲存草稿
            if (this.isCreate) {
                this.$watch('mainData', () => {
                    console.log('mainData changed, saving draft...');
                    this.saveDraft();
                }, { deep: true });
                
                this.$watch('detailItems', () => {
                    this.saveDraft();
                }, { deep: true });
            }

            this.$nextTick(() => {
                if (window.innerWidth >= 768) {
                    document.querySelector('main').style.overflow = 'hidden';
                }
                this.initDatePicker();
                this.initDatePicker({
                    enableTime: true,
                    dateFormat: "Y-m-d H:i",
                },'.datetimepicker');
                this.initSelect();
                this.initFilePond();
                this.initQuillEditor();
                this.initFlow();
                this.initAutoResizeIframe();
                
                // 執行自定義初始化回調(如果有設定)
                if (typeof this.customInitCallback === 'function') {
                    this.customInitCallback();
                }
            });
        },
        // 初始化 iframe 自動調整高度
        initAutoResizeIframe() {
            const iframes = document.querySelectorAll('.aiframe');
            
            iframes.forEach(iframe => {
                // 監聽 iframe 載入完成
                iframe.addEventListener('load', () => {
                    this.resizeIframe(iframe);
                });
                
                // 如果已經載入,直接調整
                if (iframe.contentDocument?.readyState === 'complete') {
                    this.resizeIframe(iframe);
                }
            });
        },
        // 調整單一 iframe 高度
        resizeIframe(iframe) {
            try {
                // 取得 iframe 內容的實際高度
                const iframeDoc = iframe.contentDocument || iframe.contentWindow.document;
                
                // 取得所有可能影響高度的元素
                const mainContent = iframeDoc.getElementById('form-content');
                let totalHeight = 0;
                
                if (mainContent) {
                    // 主內容高度
                    totalHeight += mainContent.scrollHeight;

                    // 額外的 padding/margin (根據實際 CSS 調整)
                    const extraPadding = 0;
                    iframe.style.height = (totalHeight + extraPadding) + 'px';
                }
                
            } catch (error) {
                console.warn('無法調整 iframe 高度 (可能跨域限制):', error);
                // 如果無法存取 iframe 內容,使用預設高度
                iframe.style.height = '600px';
            }
        },
        //選擇表單欄位指定人員
        specSelect(column) {
            dd(column);
            const filed = this.$refs.specField.value;
            if(filed !== column){
                return;
            }
            this.specNameLabel = this.$refs[column + '_label']?.innerText ?? '';
            if(this.$refs[column].selectedOptions){
                this.specName = this.$refs[column].selectedOptions[0]?.text ?? '';
            }else{
                this.specName = this.$refs[column].value ?? '';
            }
        },
        //自動增高
        resize(el) { 
            el.style.height = 'auto'; 
            el.style.height = (el.scrollHeight + 8) + 'px';
        },        
        //模擬
        impersonate(id) {
            //const url =
            fetch(`/admin/users/${id}/impersonate`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Content-Type': 'application/json'
                }
            }).then(response => {
                if (response.ok) {
                    //重新讀取頁面
                    location.reload();
                } else {
                    console.error('模擬登入失敗');
                }
            })
            .catch(error => console.error('錯誤:', error));
        },
        //新增明細
        addDetail(target = this.detailItems, empty = false) {
        //addDetail(details='detailItems') {
            if(empty){
                target.push({...empty});
            }else{
                target.push(this.createEmptyDetail());
            }
            this.$nextTick(() => {
                this.initSelect();
                this.initDatePicker();
                // 如果有自定義回調則執行
                if (typeof this.customDetailCallback === 'function') {
                    this.customDetailCallback();
                }
            });
        },        
        //刪除明細
        removeDetail(idx, target = this.detailItems) {
            // 防止刪除最後一個明細(當需要明細時)
            if (this.requireDetails && target.length <= 1) {
                notyf.error('至少需要保留一筆明細資料');
                return;
            }
            target.splice(idx, 1);
            if (typeof this.customDetailCallback === 'function') {
                this.customDetailCallback();
            }
        },
        //切換全選
        toggleSelectAll() {
            if (this.selectAll) {
                // 全選 - 將所有索引加入 selectedRows
                this.selectedRows = this.detailItems.map((item, idx) => idx);
            } else {
                // 取消全選
                this.selectedRows = [];
            }
        },
        // 更新全選狀態 (當手動勾選時檢查)
        updateSelectAllState() {
            this.selectAll = this.selectedRows.length === this.detailItems.length;
        },
        getNoneRowsCount() {
            return this.detailItems.filter(item => this.isNoneRow(item)).length;
        },
        copyRows() {
            // 複製 selectedRows 中的每一列
            if (!this.selectedRows || this.selectedRows.length === 0) return;
            // 依序複製，並移除 id、wip_id 等唯一欄位
            this.selectedRows.forEach(idx => {
                const row = { ...this.detailItems[idx] };
                // 移除唯一識別欄位，避免重複
                /* delete row.id;
                delete row.wip_id; */
                // 你可以根據需求清空其他欄位
                // row.facility_no = '';
                this.detailItems.push(row);
            });
            // 清空選取
            this.selectedRows = [];

            if (typeof this.customDetailCallback === 'function') {
                this.customDetailCallback();
            }
        },
        // 刪除未填寫的列
        deleteNoneRows() {
            const count = this.getNoneRowsCount();
            
            if (count === 0) {
                Swal.fire({
                    icon: 'info',
                    title: '提示',
                    text: '沒有未填寫的列',
                    confirmButtonText: '確定'
                });
                return;
            }
            
            Swal.fire({
                icon: 'warning',
                title: '確認刪除',
                text: `確定要刪除 ${count} 列未填寫的明細嗎?`,
                showCancelButton: true,
                confirmButtonText: '確定刪除',
                cancelButtonText: '取消',
                confirmButtonColor: '#d33',
            }).then((result) => {
                if (result.isConfirmed) {
                    // 過濾掉未填寫的列
                    this.detailItems = this.detailItems.filter(item => !this.isNoneRow(item));
                    
                    // 重新計算總金額
                    //this.calculateTotals();
                    
                    // 清空選取狀態
                    this.selectedRows = [];
                    this.selectAll = false;

                    if (typeof this.customDetailCallback === 'function') {
                        this.customDetailCallback();
                    }
                    
                    notyf.success(`已刪除 ${count} 列未填寫的明細`);
                    /* Swal.fire({
                        icon: 'success',
                        title: '刪除成功',
                        text: `已刪除 ${count} 列未填寫的明細`,
                        timer: 1500,
                        showConfirmButton: false
                    }); */
                }
            });
        },
        // 刪除選取的列
        deleteSelectedRows() {
            if (this.selectedRows.length === 0) {
                notyf.error('請先勾選要刪除的明細');
                return;
            }
            
            const deleteCount = this.selectedRows.length;
            
            /* if (!confirm(`確定要刪除 ${deleteCount} 筆明細嗎?`)) {
                return;
            } */
            
            // 按索引降序排序,從後往前刪除 (避免索引錯亂)
            const sortedIndexes = [...this.selectedRows].sort((a, b) => b - a);
            
            sortedIndexes.forEach(idx => {
                console.log('刪除明細索引:', idx, this.detailItems[idx]);
                this.detailItems.splice(idx, 1);
            });
            
            // 清空選取狀態
            this.selectedRows = [];
            this.selectAll = false;
            
            /* // 重新計算總金額
            this.calculateTotalAmount(); */
            
            notyf.success(`已刪除 ${deleteCount} 筆明細`);
            console.log('刪除後剩餘明細:', this.detailItems);

            if (typeof this.customDeleteCallback === 'function') {
                this.customDeleteCallback(deleteCount, sortedIndexes);
            }

            if (typeof this.customDetailCallback === 'function') {
                this.customDetailCallback();
            }
        },
        copyTable(withLabel = true) {
            // 1. 取得第一個 .d-item 裡的所有 label，作為表頭
            const firstRow = document.querySelector('.d-item');
            if (!firstRow) {
                notyf.error('找不到資料列');
                return;
            }
            let rows = [];
            if (withLabel) {
                const labels = Array.from(firstRow.querySelectorAll('label.label'))
                    .map(label => label.innerText.replace(/\s*\(.*\)/, '').trim());
                rows.push(labels.join('\t'));
            }
            // 2. 取得所有 .d-item 的資料
            document.querySelectorAll('.d-item').forEach(row => {
                const inputs = row.querySelectorAll('input[type="text"]');
                const values = Array.from(inputs).map(input => input.value || '');
                rows.push(values.join('\t'));
            });
            // 3. 複製到剪貼簿
            const tableText = rows.join('\n');
            if (navigator.clipboard) {
                navigator.clipboard.writeText(tableText)
                    .then(() => notyf.success('已複製表格到剪貼簿'))
                    .catch(() => notyf.error('複製失敗，請手動複製'));
            } else {
                const textarea = document.createElement('textarea');
                textarea.value = tableText;
                document.body.appendChild(textarea);
                textarea.select();
                document.execCommand('copy');
                document.body.removeChild(textarea);
                notyf.success('已複製表格到剪貼簿');
            }
        },
        //建立空白明細項目(請在頁面 JS 中覆寫此方法)
        createEmptyDetail() {
            notyf.error('系統錯誤：明細結構未定義');
            return {};
        },
        getApprovalActionLabel() {
            const map = {
                submit: '即將流向',
                approved: '即將流向',
                back: '退回到',
                rejected: '即將流向',
                transfer: '轉他人處理人員',
                add_sign: '加簽人員',
                inquiry: '詢問意見人員',
            };
            return map[this.approvalAction] || '';
        },
        getApprovalSubmitLabel(action) {
            const map = {
                submit: '提交',
                approved: '通過',
                back: '退回',
                rejected: '駁回申請',
                transfer: '轉他人處理',
                add_sign: '加簽',
                inquiry: '詢問意見',
                conditional: '判斷條件',
                add_approved: '加簽同意',
                add_rejected: '加簽不同意',
            };
            if(action){
                return map[action] || action;
            }
            return map[this.approvalAction] || '提交';
        },
        /* getApprovalActionLabel() {
            const map = {
                submit: '通過',
                approved: '退回',
                back: '駁回申請',
                rejected: '駁回申請',
                transfer: '轉他人處理',
                add_sign: '加簽',
                inquiry: '詢問意見',
            };
            return map[this.approvalAction] || '提交';
        }, */
        submitBtnClass() {
            return {
                'btn-disabled': !this.approvalAction,
                'btn-accent': ['submit', 'approved'].includes(this.approvalAction),
                'btn-error': ['back', 'rejected'].includes(this.approvalAction),
                'btn-warning': ['transfer', 'add_sign', 'inquiry'].includes(this.approvalAction),
            };
        },
        setAutoClose(val) {
            this.autoClose = val;
            window.flowAutoClose = this.autoClose
            localStorage.setItem('flowAutoClose', JSON.stringify(val));
        },
        makeTemplate(html, comment, isClose=true) {
            html = html || '';
            comment = comment || '';
            const fileDiv = `<div class="flex w-full">
                            <label for="swal-comment" class="label block text-left ft14">附件</label>
                            <input type="file" 
                                id="swalFiles"
                                class="filepond" 
                                multiple
                                data-max-files="10"
                                data-max-file-size="10MB"> 
                        </div>`;
            const closeDiv = `<div class="flex flex-col w-full">
                                <label class="checkbox-wrapper">
                                    <input type="checkbox" value="autoClose" x-model="autoClose" @change="setAutoClose($event.target.checked)"/>
                                    <span class="text-sm">審核完自動關閉視窗(會記憶)</span>
                                </label>
                            </div>`;
            const autoImpersonate = 
                    `<div class="flex flex-col w-full">
                        <label class="checkbox-wrapper">
                            <input type="checkbox" name="autoImpersonate" value="1" x-model="autoImpersonate" @change="setAutoImpersonate($event.target.checked)"/>
                            <span class="text-sm">超級管理員自動模擬下一位</span>
                        </label>
                    </div>`;
            return `
                <form x-data="flowModal()" id="swalForm" autocomplete="off" class="flex justify-center gap-4 mt-2">
                    <div class="flex flex-col items-start gap-2 w-[350px]">
                        ${html}
                        <div class="flex flex-col w-full">
                            <label for="swal-comment" class="label block text-left ft14">處理意見</label>
                            <textarea name="comment" x-model="comment" class="input w-full py-2 resize-none whitespace-pre-wrap break-words" placeholder="(選填)"  rows="3" x-init="resize($el)" @input="resize($el)" x-effect="$nextTick(() => resize($el))">${comment}</textarea>
                        </div>
                        ${isClose ? closeDiv : ''}
                        ${isImpersonated ? autoImpersonate : ''}                     
                    </div>
                </form>
            `;
        },
        swalOptions(title) {
            let swalOptions = {
                title: `<div class="mt-6">${title}</div>`,
                showCancelButton: true,
                confirmButtonText: '確定',
                cancelButtonText: '取消',
                /* didOpen: () => {
                    const textarea = document.querySelector('.swal2-container textarea');
                    this.autoResizeTextarea(textarea);
                }, */
                /* preConfirm: () => {
                    const swalFiles = document.getElementById('swalFiles')?.files;
                    const mainInput = document.querySelector('[name="comment_attachments[]"]');

                    const dt = new DataTransfer();
                    Array.from(swalFiles).forEach(file => dt.items.add(file));
                    mainInput.files = dt.files;
                } */
            };
            return swalOptions;
        },
        //送出表單
        async submit(event) {
            const submitter = event?.submitter;
            this.submitAction = submitter?.value || 'normal'; // save 或 submit

            //新建
            if(this.isCreate){
                await this.submitForm(this.createUrl, {
                    event,
                    validation: this.rules(),
                    beforeSubmit: async () => {
                        console.log('提交前驗證');
                        // 明細不可為空
                        if (this.requireDetails && !this.detailItems.length) {
                            notyf.error('請至少新增一筆明細資料');
                            return false; // 阻止提交
                        }
                        // 執行自定義驗證(如果有設定)
                        if (typeof this.customSubmitValidation === 'function') {
                            const validationResult = await this.customSubmitValidation();
                            if (validationResult === false) {
                                return false; // 驗證失敗,終止提交
                            }
                        }                        
                        return true; // 驗證通過,繼續提交
                    },
                    // 資料處理
                    processData: (data) => {
                        data.append('submitAction', this.submitAction);
                        // 處理提交的資料
                        /* return {
                            ...data,
                            submitAction: this.submitAction
                        }; */
                    },
                    afterSuccess: (result) => {
                        // 提交成功後清除草稿
                        this.clearDraft();
                        if (this.submitAction === 'save') {
                            // 暫存成功
                            Swal.fire({
                                title: '暫存成功！',
                                text: '您的草稿已儲存',
                                icon: 'success',
                                confirmButtonText: '確定',
                                timer: 1000,
                                showConfirmButton: false
                            }).then(() => {
                                this.setButtonState(null);
                                window.location.href = `/request/${result.uuid}`;
                            });
                        } else {
                            // 提交成功
                            Swal.fire({
                                title: '提交成功！',
                                text: '您的單已經成功提交',
                                icon: 'success',
                                confirmButtonText: '確定',
                                confirmButtonColor: '#749c98',
                                allowOutsideClick: false,
                                allowEscapeKey: false
                            }).then((res) => {
                                this.setButtonState(null);
                                if (res.isConfirmed) { 
                                    window.location.href = `/request/${result.uuid}`;
                                }
                            });
                        }
                    },
                });
            //審核流程
            }else{                
                const uuid = this.requestUuid;
                //const txt = this.getApprovalSubmitLabel();
                await this.submitForm(`/approval/${uuid}`, {
                    event,
                    validation: this.rules(),
                    beforeSubmit: async () => {
                        // 明細不可為空
                        if (this.requireDetails && !this.detailItems.length) {
                            notyf.error('請至少新增一筆明細資料');
                            return false; // 阻止提交
                        }                        
                        // 執行自定義驗證(如果有設定)
                        if (typeof this.customSubmitValidation === 'function') {
                            const validationResult = await this.customSubmitValidation();
                            if (validationResult === false) {
                                return false; // 驗證失敗,終止提交
                            }
                        }

                        if (this.submitAction === 'save') {
                            return true; // 暫存不跳 Swal
                        }


                        switch (this.submitAction) {
                            case 'submit':
                                {
                                    let swalOptions = this.swalOptions('確定要提交嗎？');
                                    swalOptions.confirmButtonText = '確定提交';
                                    swalOptions.html = this.makeTemplate('','',false);
                                    const result = await Swal.fire(swalOptions);
                                    return result.isConfirmed;
                                }
                            case 'approved':
                                {
                                    let swalOptions = this.swalOptions('確定要核准嗎？');
                                    swalOptions.confirmButtonText = '確定核准';
                                    swalOptions.html = this.makeTemplate('','同意');
                                    window.flowComment = '同意';
                                    const result = await Swal.fire(swalOptions);
                                    return result.isConfirmed;
                                }
                            case 'back':
                                {
                                    const div = document.getElementById('backDiv');
                                    let swalOptions = this.swalOptions('選擇退回節點及類型');
                                    swalOptions.confirmButtonText = '確定退回';
                                    swalOptions.confirmButtonColor = '#cf6c6c';
                                    swalOptions.html = this.makeTemplate(div ? div.innerHTML : '');
                                    window.flowComment = '';
                                    const result = await Swal.fire(swalOptions);
                                    return result.isConfirmed;
                                }
                            case 'rejected':
                                {
                                    let swalOptions = this.swalOptions('確定要駁回嗎？');
                                    swalOptions.confirmButtonText = '確定駁回';
                                    swalOptions.confirmButtonColor = '#cf6c6c';
                                    swalOptions.html = this.makeTemplate('<div class="orange w-full text-center">駁回後將結束此流程</div>');
                                    window.flowComment = '';
                                    const result = await Swal.fire(swalOptions);
                                    return result.isConfirmed;
                                }
                            case 'transfer':
                                {
                                    const div = document.getElementById('userDiv');
                                    let swalOptions = this.swalOptions('轉他人處理');
                                    swalOptions.confirmButtonText = '確定轉移';
                                    swalOptions.html = this.makeTemplate(div ? div.innerHTML : '');
                                    window.flowComment = '';
                                    const result = await Swal.fire(swalOptions);
                                    return result.isConfirmed;
                                }
                            case 'add_sign':
                                {
                                    const div = document.getElementById('usersDiv');
                                    let swalOptions = this.swalOptions('加簽');
                                    swalOptions.confirmButtonText = '確定加簽';
                                    swalOptions.html = this.makeTemplate(div ? div.innerHTML : '');
                                    window.flowComment = '';
                                    const result = await Swal.fire(swalOptions);
                                    return result.isConfirmed;
                                }
                            case 'add_approved':
                                {
                                    let swalOptions = this.swalOptions('同意');
                                    swalOptions.confirmButtonText = '確定';
                                    swalOptions.html = this.makeTemplate('','同意');
                                    window.flowComment = '同意';
                                    const result = await Swal.fire(swalOptions);
                                    return result.isConfirmed;
                                }
                            case 'add_rejected':
                                {
                                    let swalOptions = this.swalOptions('不同意');
                                    swalOptions.confirmButtonText = '確定';
                                    swalOptions.html = this.makeTemplate('','同意');
                                    window.flowComment = '不同意';
                                    const result = await Swal.fire(swalOptions);
                                    return result.isConfirmed;
                                }
                        }
                        /* dd(this.submitAction);
                        if (this.submitAction === 'approved') {

                        }else if (this.submitAction === 'back') {
                            const div = document.getElementById('backDiv');                            
                            swalOptions.html = div.innerHTML;
                            swalOptions.title = '選擇退回類型';
                            swalOptions.confirmButtonText = '確定退回';
                            swalOptions.confirmButtonColor = '#cf6c6c';
                            const result = await Swal.fire(swalOptions);
                            return result.isConfirmed;
                        }
                        debugger; */
                        // 驗證都通過才跳 Swal
                        /* const result = await Swal.fire({
                            title: '確認操作',
                            text: `確定要${txt}？`,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: '確定',
                            cancelButtonText: '取消'
                        });
                        // 只有按下確定才繼續送出
                        return result.isConfirmed;                  */               
                        //return true; // 驗證通過,繼續提交
                    },
                    // 資料處理
                    processData: (data) => {
                        //const t = Alpine.$data(document.querySelector('[x-data="flowModal()"]'));
                        data.append('submitAction', this.submitAction);
                        data.append('approvalAction', this.submitAction);
                        /* return {
                            ...data,
                            submitAction: this.submitAction,
                            approvalAction: this.submitAction,
                            comment: t.comment,
                            backToStepId: t.backToStepId,
                            backType: t.backType,
                            user: t.user,
                            users: t.users,                            
                        }; */
                    },
                    afterSuccess: (result) => {
                        if(this.submitAction === 'save') {
                            // 暫存成功
                            Swal.fire({
                                title: '暫存成功！',
                                text: '您的草稿已儲存',
                                icon: 'success',
                                confirmButtonText: '確定',
                                confirmButtonColor: '#749c98',
                                timer: 1000,
                                showConfirmButton: false
                            }).then(() => {
                                window.location.reload();
                            });
                        }else if (this.submitAction === 'submit') {
                            notyf.success('提交完成！');
                            window.location.reload();
                        }else{
                            notyf.success('審核完成！');
                            if (window.flowAutoClose) {
                                setTimeout(() => {
                                    window.close();
                                    // fallback：如果沒被關掉，代表 close 失敗
                                    setTimeout(() => {
                                        window.location.reload();
                                    }, 300);
                                }, 500);
                            } else {
                                window.location.reload();
                            }
                            /* if(window.flowAutoClose){                                
                                setTimeout(() => {
                                    window.close();
                                }, 500);
                            }else{
                                window.location.reload();
                            } */
                        }
                    },
                });
            }
        },
    };
}