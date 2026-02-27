//載入Table共用模組
import { tableMixin } from '@/tableMixin.js';
import { initMixin } from '@/initMixin.js';
window.app = function () {
    return {
        ...tableMixin(),
        //全域搜尋欄位
        searchFields: [
            { field: "name", type: "like" }, //流程名稱
            { field: "slug", type: "like" }, //Slug
            { field: "form_controller", type: "like" }, //Controller
        ],
        //初始化
        init() {
            this.createTable(`/admin/approval/data`);
        },
        //設置欄位
        setColumns() {
            return [
                { title: "流程名稱", field: "name", width: "200", headerFilter: "input" },
                { title: "Slug", field: "slug", width: "200", headerFilter: "input" },
                { title: "Controller", field: "form_controller", width: "400", headerFilter: "input" },
                /* { title: "Method", field: "form_method", width: "80", headerFilter: "input" },
                { title: "Param Key", field: "form_param_key", width: "80", headerFilter: "input" }, */
                { title: "建立者", field: "creator", width: "90", headerFilter: "input" },
                { title: "建立時間", field: "created_at", width: "160", headerFilter: "input" },
                {
                    title: "版本", field: "current_version", width: "70", headerFilter: "input",
                    formatter: function (cell) {
                        const rowValue = cell.getValue();
                        return `v${rowValue}`;
                    },
                },
                {
                    title: "狀態", field: "flow_status", width: "80", headerFilter: "input",
                    formatter: function (cell) {
                        const rowValue = cell.getValue();
                        if (rowValue == '草稿') {
                            return `<span class="">草稿</span>`;
                        } else if (rowValue == '發佈') {
                            return `<span class="green">已發佈</span>`;
                        } else if (rowValue == '停用') {
                            return `<span class="red">停用</span>`;
                        }
                    },
                },
                { title: "總筆數", field: "total_count", width: "60", headerFilter: "input",
                    formatter: function (cell) {
                        const rowData = cell.getRow().getData();
                        return `<div class="xblue w-full" @click="showDetails(${rowData.id})">${rowData.total_count}</div>`;
                    },
                },
                { title: "簽核中", field: "pending_count", width: "60", headerFilter: "input" },
                { title: "已通過", field: "approved_count", width: "60", headerFilter: "input" },
                { title: "已駁回", field: "rejected_count", width: "60", headerFilter: "input" },
                {
                    title: "操作", width: "110", headerSort: false,
                    formatter: function (cell) {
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
            GlobalModal.load(`/admin/approval/create`, {
                width: '1200px'
            });
        },
        //編輯
        editModal(id) {
            GlobalModal.load(`/admin/approval/${id}/edit`, {
                width: '1200px'
            });
        },
        //刪除
        handleDelete(id) {
            this.deleteConfirm(`/admin/approval/${id}`, {
                title: '確定要刪除嗎？',
                text: '刪除後無法復原！'
            });
        },
        //顯示詳細資料
        showDetails(id) {
            GlobalModal.load(`/admin/approval/details/${id}`, {
                width: 'auto'
            });
        }
    }
}

window.detail = function () {
    return {
        ...tableMixin(),
        //初始化
        init() {
            this.createDetail(`/admin/approval/details/${$detailId}/data`, {
                placeholder: "無資料",
                initialSort: [
                    { column: "created_at", dir: "desc" },
                ],
            });
        },
        //設置欄位
        setColumns() {
            return [
                { title: "主旨", field: "subject", width: "500", hozAlign: "left", headerFilter:"input" },
                { title: "建立人", field: "creator.name", width: "70" },
                { title: "建立時間", field: "created_at", width: "140" },
                { title: "當前處理人", field: "current_user_name", width: "80" },
                { title: "狀態", field: "status.status_name", width: "80",
                    formatter: function (cell) {
                        const rowData = cell.getRow().getData();
                        let color = '';
                        switch (rowData.status.id) {
                            case 0: color = 'orange'; break;
                            case 2: color = 'blue2'; break;
                            case 3: color = 'green'; break;
                            case 4: color = 'red2'; break;
                        }
                        return `<div class="${color}">${rowData.status.status_name}</div>`;
                    },
                },
                { title: "版本", field: "flow_version", width: "60",
                    formatter: function (cell) {
                        const rowValue = cell.getValue();
                        return `v${rowValue}`;
                    },
                },
                { title: "連結", field: "uuid", width: "60", headerSort: false,
                    formatter: function (cell) {
                        const rowValue = cell.getValue();
                        return `<a href="/request/${rowValue}" target="_blank" class="xblue"><i class="fas fa-external-link-alt"></i></a>`;
                    },
                },
            ];
        },
    }
}


import { createApp, ref, onMounted, onUnmounted, markRaw } from 'vue';
import { VueFlow, useVueFlow, MarkerType, Handle } from '@vue-flow/core'
import { Background } from '@vue-flow/background'
import { Controls } from '@vue-flow/controls'
import StartNode from '@/components/nodes/StartNode.vue'
import EndNode from '@/components/nodes/EndNode.vue'
import SingleNode from '@/components/nodes/SingleNode.vue'
import GroupNode from '@/components/nodes/GroupNode.vue'
import HexNode from '@/components/nodes/HexNode.vue'
import DiamondNode from '@/components/nodes/DiamondNode.vue'
import SmartEdge from '@/components/nodes/SmartEdge.vue'
const GRID_SIZE = 20;//網格寬
window.isHandleKeydown = false;

import { formMixin } from '@/formMixin.js';
window.form = function () {
    return {
        ...formMixin(),
        vueApp: null,
        init() {
            this.initData();
            this.initVueFlow();
        },
        initVueFlow() {
            if (this.vueApp) {
                this.vueApp.unmount();
            }
            if (this.$refs.flowDefinition.value) {
                window.flowDefinition = JSON.parse(this.$refs.flowDefinition.value);
            } else {
                window.flowDefinition = null;
            }
            //建立Vue
            const vueApp = createApp({
                setup() {
                    const { fromObject, toObject, onNodeDragStop, onConnect, addNodes, addEdges, updateNode, setEdges, removeNodes, removeEdges, onNodeDoubleClick, setNodes, setViewport, getNodes, getSelectedNodes, getSelectedEdges } = useVueFlow();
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
                    //if (!window.handleKeydown) {
                    const handleKeydown = function (e) {
                        //刪除節點或連線
                        if (e.key === 'Delete') {
                            const snode = getSelectedNodes.value;
                            const sedge = getSelectedEdges.value;
                            /* console.log('Selected Nodes:', snode);
                            console.log('Selected Edges:', sedge); */
                            if (snode.length > 0) {
                                const hasProtected = snode.some(n => n.id === 'START' || n.id === 'END');
                                if (hasProtected) {
                                    notyf.error('起草與結束節點不可刪除');
                                } else {
                                    removeNodes(snode.map(n => n.id));
                                }
                            }
                            if (sedge.length > 0) {
                                removeEdges(sedge.map(e => e.id));
                            }
                        }
                    }
                    //}
                    onMounted(() => {
                        //如果有資料就還原
                        if (window.flowDefinition) {
                            fromObject(window.flowDefinition);
                            //沒有資料時的預設節點
                        } else {
                            addNodes([
                                { id: 'START', type: 'startNode', position: { x: 20, y: 20 }, data: { label: '起草', type: 'start' }, class: 'start-nodes' },
                                { id: 'END', type: 'endNode', position: { x: 500, y: 20 }, data: { label: '結束', type: 'end' }, class: 'end-nodes' }
                            ]);
                        }
                        //雙擊事件
                        onNodeDoubleClick((e) => {
                            //將節點資料傳入全域
                            window.clickNode = e.node;
                            //開啟Modal
                            GlobalModal.load(`/admin/approval/step`, {
                                width: '400px',
                                params: e.node.data
                            });
                            //取消他的選取狀態
                            setNodes((nds) =>
                                nds.map(n => n.id === e.node.id ? { ...n, selected: false } : n)
                            )
                        });
                        //連線時
                        onConnect((params) => {
                            //const edges = getSelectedEdges.value || [];
                            const nodes = getNodes.value;
                            const sourceNode = nodes.find(n => n.id === params.source);


                            // 防止自己連自己
                            if (params.source === params.target) {
                                notyf.error('不能連接到自己！');
                                return;
                            }

                            /* if (!(params.sourceHandle === 'bottom' && params.targetHandle === 'top')) {
                                notyf.error('只允許下連上！');
                                return;
                            } */

                            // 限制 groupNode/single 只能一條線
                            if (sourceNode && !['conditional', 'decision'].includes(sourceNode.data.type)) {
                                const outgoing = window.vueApp.getFlow().edges.filter(e => e.source === params.source);
                                if (outgoing.length >= 1) {
                                    notyf.error('只能有一條輸出線');
                                    return;
                                }
                            }

                            // 判斷是否為 conditional 節點
                            //const isConditional = sourceNode && sourceNode.data.type === 'conditional';
                            //const edgeType = isConditional ? 'straight' : 'step';

                            addEdges([{
                                id: `e${params.source}-${params.target}`,
                                source: params.source,
                                target: params.target,
                                sourceHandle: params.sourceHandle,
                                targetHandle: params.targetHandle,
                                type: 'smartEdge',
                                data: { text: '' },
                                markerEnd: {
                                    type: MarkerType.ArrowClosed,
                                    width: 30,
                                    height: 20,
                                    color: '#aaa',
                                },
                            }]);
                        });
                        //自動吸附格線
                        onNodeDragStop(({ node }) => {
                            const snap = (v) => Math.round(v / GRID_SIZE) * GRID_SIZE;
                            node.position.x = snap(node.position.x);
                            node.position.y = snap(node.position.y);
                        });
                        /* console.log(handleKeydown)
                        document.removeEventListener('keydown', handleKeydown); */
                        console.log(window.isHandleKeydown)
                        //if(!window.isHandleKeydown){
                        document.addEventListener('keydown', handleKeydown);
                        window.isHandleKeydown = true;
                        //}
                    });
                    /* onUnmounted(() => {
                        document.removeEventListener('keydown', window.handleKeydown);
                    }); */

                    //取得node的下一個可用id
                    function getNextNodeId(type = 'N') {
                        const nodes = getNodes.value;
                        // 只找 id 形如 N-數字 的節點
                        let usedNumbers = [];
                        if (type == 'C') {
                            usedNumbers = nodes
                                .map(n => n.id)
                                .filter(id => /^C\d+$/.test(id))
                                .map(id => parseInt(id.slice(1)))
                                .sort((a, b) => a - b);
                        } else {
                            usedNumbers = nodes
                                .map(n => n.id)
                                .filter(id => /^N\d+$/.test(id))
                                .map(id => parseInt(id.slice(1)))
                                .sort((a, b) => a - b);
                        }

                        // 找出最小未被使用的正整數
                        let next = 1;
                        for (const num of usedNumbers) {
                            if (num === next) {
                                next++;
                            } else if (num > next) {
                                break;
                            }
                        }
                        return `${type}${next}`;
                    }

                    function addNode(type) {
                        const position = { x: 900, y: 0 };
                        //單人簽核
                        if (type == 1) {
                            const len = getNodes.value.length - 2;
                            addNodes({
                                id: getNextNodeId(),
                                type: 'singleNode',
                                position: position,
                                data: {
                                    label: '單人簽核',
                                    type: 'single',
                                    sameName: false,
                                    approverType: '1',
                                    roleId: null,
                                    userId: null,
                                    fieldName: null,
                                    specialUser: null,
                                    areaAuto: false,
                                    canSkip: false,
                                    sendApi: false,
                                    apiMethod: 'POST',
                                    apiUrl: '',
                                    apiParams: '',
                                    apiComment: '',
                                },
                                class: 'single-nodes',
                                sourcePosition: 'right',
                                targetPosition: 'left',
                            });
                        } else if (type == 2) {
                            //會簽
                            const len = getNodes.value.length - 2;
                            addNodes({
                                id: getNextNodeId(),
                                type: 'groupNode',
                                position: position,
                                data: {
                                    type: 'parallel',
                                    approverType: '1',
                                    roles: [
                                        { id: '', name: '' },
                                        { id: '', name: '' },
                                    ],
                                    sendApi: false,
                                    apiMethod: 'POST',
                                    apiUrl: '',
                                    apiParams: '',
                                    apiComment: '',
                                },
                                class: 'group-node parallel',
                                sourcePosition: 'right',
                                targetPosition: 'left',
                            });
                        } else if (type == 3) {
                            //擇一簽核
                            const len = getNodes.value.length - 2;
                            addNodes({
                                id: getNextNodeId(),
                                type: 'groupNode',
                                position: position,
                                data: {
                                    type: 'or',
                                    approverType: '1',
                                    roles: [
                                        { id: '', name: '' },
                                        { id: '', name: '' },
                                    ],
                                    sendApi: false,
                                    apiMethod: 'POST',
                                    apiUrl: '',
                                    apiParams: '',
                                    apiComment: '',
                                },
                                class: 'group-node or',
                                sourcePosition: 'right',
                                targetPosition: 'left',
                            });
                        } else if (type == 4) {
                            //API節點
                            const len = getNodes.value.length - 2;
                            addNodes({
                                id: getNextNodeId(),
                                type: 'hexNode',
                                position: position,
                                data: {
                                    label: 'API節點',
                                    type: 'api',
                                    sendApi: true,
                                    apiMethod: 'POST',
                                    apiUrl: '',
                                    apiParams: '',
                                    apiComment: '',
                                },
                                class: 'api-node',
                                sourcePosition: 'right',
                                targetPosition: 'left',
                            });
                        } else if (type == 5) {
                            //條件判斷
                            const len = getNodes.value.length - 2;
                            addNodes({
                                id: getNextNodeId('C'),
                                type: 'diamondNode',
                                position: position,
                                data: {
                                    label: '條件判斷',
                                    type: 'conditional',
                                    conditionSource: 'form',
                                    apiMethod: 'POST',
                                    apiUrl: '',
                                    apiParams: '',
                                    apiComment: '',
                                },
                                class: 'conditional-node',
                                sourcePosition: 'right',
                                targetPosition: 'left',
                            });
                        } else if (type == 6) {
                            //人工決策
                            const len = getNodes.value.length - 2;
                            addNodes({
                                id: getNextNodeId('C'),
                                type: 'diamondNode',
                                position: position,
                                data: {
                                    label: '人工決策',
                                    type: 'decision',
                                    apiMethod: 'POST',
                                    apiUrl: '',
                                    apiParams: '',
                                    apiComment: '',
                                },
                                class: 'decision-node',
                                sourcePosition: 'right',
                                targetPosition: 'left',
                            });
                        }
                    }

                    //更新節點
                    function updateNodeData(id, data) {
                        updateNode(id, data);
                    }
                    //更新線的文字
                    function updateEdgeText(id, text) {
                        setEdges((eds) =>
                            eds.map((e) =>
                                e.id == id ? { ...e, data: { ...e.data, text: text } } : e
                            )
                        )
                    }
                    //鎖住畫布
                    const locked = ref(true);
                    function lock() {
                        locked.value = !locked.value;
                    }
                    //還原畫布位置
                    function returnView() {
                        setViewport({ x: 0, y: 0, zoom: 1 }, { duration: 0 });
                    }
                    //取得流程圖
                    function getFlow() {
                        return toObject();
                    }
                    return { addNode, updateNodeData, updateEdgeText, getFlow, nodeTypes, edgeTypes, lock, locked, returnView };
                },
                template: `
                    <VueFlow 
                        style="width:100%;height:100%" 
                        :zoom-on-scroll="!locked"
                        :pan-on-drag="!locked"
                        :auto-pan-on-connect="!locked"
                        :auto-pan-on-node-drag="!locked"
                        :node-types="nodeTypes"
                        :edge-types="edgeTypes"
                    >
                        <Controls 
                            :show-zoom="false"
                            :show-interactive="false"
                        >
                            <button type="button" @click="returnView()" class="vue-flow__controls-button" title="回原位置">
                                <span class="material-symbols-outlined ft16">replay</span>
                            </button>
                            <div class="vue-flow__controls-button p-0 text-center">
                                <label class="swap w-full p-[5px]">
                                    <input type="checkbox" @change="lock()" />
                                    <!--<span class="material-symbols-outlined swap-on">lock</span>
                                    <span class="material-symbols-outlined swap-off">lock_open</span>-->
                                    <i class="fa-solid fa-lock swap-off"></i>
                                    <i class="fa-solid fa-lock-open swap-on"></i>
                                </label>
                            </div>
                        </Controls>
                        <Background variant="lines" gap="20" color="#eee" />
                    </VueFlow>
                `
            });
            vueApp.component('VueFlow', VueFlow);
            vueApp.component('Background', Background);
            vueApp.component('Controls', Controls);
            vueApp.component('Handle', Handle);
            vueApp.component('GroupNode', GroupNode);
            vueApp.component('HexNode', HexNode);
            vueApp.component('DiamondNode', DiamondNode);
            this.vueApp = vueApp.mount('#vue-flow');
            window.vueApp = this.vueApp;
        },
        lock() {
            this.vueApp.lock();
        },
        returnView() {
            this.vueApp.returnView();
        },
        // 定義驗證規則
        rules() {
            return {
                name: [
                    { type: 'required', message: '必填欄位' },
                ],
                slug: [
                    { type: 'required', message: '必填欄位' },
                ],
                /* form_route: [
                    { type: 'required', message: '必填欄位' },
                ],
                form_model: [
                    { type: 'required', message: '必填欄位' },
                ], */
            };
        },
        checkNode() {
            const flow = this.vueApp.getFlow();
            const nodes = flow.nodes || [];
            const edges = flow.edges || [];

            // 檢查每個節點的連線
            const unconnected = nodes.filter(node => {
                const inEdge = edges.some(edge => edge.target === node.id);
                const outEdge = edges.some(edge => edge.source === node.id);
                if (node.data.type === 'start') {
                    return !outEdge; // start 只要有輸出
                }
                if (node.data.type === 'end') {
                    return !inEdge; // end 只要有輸入
                }
                // 其他節點要有輸入或輸出至少一條
                return !(inEdge || outEdge);
            });

            if (unconnected.length > 0) {
                notyf.error('有節點未正確連線，請檢查流程圖！');
                return false;
            }
            return true;
        },
        //發送表單
        async submit(e) {
            if (!this.checkNode()) return;
            const action = e.submitter ? e.submitter.value : null;
            //dd(action);
            await this.submitForm('/admin/approval', {
                validation: this.rules(),
                processData: (data) => {
                    data.append('action', action);
                    data.append('flow_definition', JSON.stringify(this.vueApp.getFlow()));
                },
            });
        },
    }
}

window.step = function () {
    return {
        ...initMixin(),
        nodeType: 'single',
        nodeLabel: '',
        sameName: false,
        approverType: '1',
        roleId: null,
        roles: [],
        userId: null,
        modelName: null,
        fieldName: null,
        areaAuto: false,
        canSkip: false,
        sendApi: false,
        apiMethod: 'POST',
        apiUrl: '',
        apiParams: '',
        apiComment: '',
        roleName: '',
        conditions: [],
        conditionSource: '1',
        conditionField: '',
        specialUser: '',
        init() {
            //dd(window.clickNode.data);
            this.$refs.nodeID.textContent = window.clickNode.id;
            this.nodeType = window.clickNode.data.type;
            this.nodeLabel = window.clickNode.data.label;
            this.sameName = window.clickNode.data.sameName;
            this.approverType = window.clickNode.data.approverType;
            this.roleId = window.clickNode.data.roleId;
            this.roles = window.clickNode.data.roles;
            this.userId = window.clickNode.data.userId;
            this.fieldName = window.clickNode.data.fieldName;
            this.areaAuto = window.clickNode.data.areaAuto;
            this.canSkip = window.clickNode.data.canSkip;
            this.sendApi = window.clickNode.data.sendApi;
            this.apiMethod = window.clickNode.data.apiMethod;
            this.apiUrl = window.clickNode.data.apiUrl;
            this.apiParams = window.clickNode.data.apiParams;
            this.apiComment = window.clickNode.data.apiComment;
            this.conditionSource = window.clickNode.data.conditionSource;
            this.conditionField = window.clickNode.data.conditionField;
            this.specialUser = window.clickNode.data.specialUser;

            if (this.roleId) {
                const ts = this.$refs.roleSelect.tomselect;
                this.roleName = ts.options[this.roleId].text;
                ts.setValue(this.roleId);
            }
            if (this.userId) {
                const ts = this.$refs.userSelect.tomselect;
                //this.userName = ts.options[this.userId].text;
                ts.setValue(this.userId);
            }
            if (this.specialUser) {
                const ts = this.$refs.specialUserSelect.tomselect;
                //this.userName = ts.options[this.userId].text;
                ts.setValue(this.specialUser);
            }
            if (this.apiMethod) {
                const ts = this.$refs.apiMethodSelect.tomselect;
                ts.setValue(this.apiMethod);
            }

            if(this.roles && this.roles.length > 0){
                const ts = this.$refs.rolesSelect.tomselect;
                const roleIds = this.roles.map(r => r.id);
                ts.setValue(roleIds);
            }

            // 取得所有從此節點出去的 edge
            if (this.nodeType === 'conditional') {
                const flow = window.vueApp.getFlow();
                const edges = flow.edges || [];
                const savedConditions = (window.clickNode.data.conditions || []);
                // 找出所有從這個節點出去的 edge
                this.conditions = edges
                    .filter(e => e.source === window.clickNode.id)
                    .map(e => {
                        // 以 edge id 對應已存資料
                        const saved = savedConditions.find(c => c.id === e.id);
                        return {
                            id: e.id,
                            target: e.target,
                            label: saved ? saved.label : (e.label || ''),
                            value: saved ? saved.value : (e.value || ''),
                        };
                    });
            }
        },
        onRoleChange() {
            const ts = this.$refs.roleSelect.tomselect;
            this.roleName = ts.options[this.roleId].text;
            if (this.sameName) {
                this.nodeLabel = this.roleName;
            }
        },
        onRolesChange(e) {
            // 假設你有一個 rolesOptions 陣列 [{id, name}]
            const selectedOptions = Array.from(e.target.selectedOptions);
            this.roles = selectedOptions.map(opt => ({
                id: opt.value,
                name: opt.text
            }));
            //dd(this.roles);
        },
        // 當同角色名稱checkbox改變時
        onSameNameChange() {
            if (this.sameName && this.roleName) {
                this.nodeLabel = this.roleName;
            }
        },
        onEdgeLabelChange(idx, field, val) {
            // 直接修改 this.conditions 裡對應欄位
            if (this.conditions[idx]) {
                this.conditions[idx][field] = val;
            }
        },
        onConfirm() {
            //dd(window.clickNode);
            if (this.nodeType == 'start') {
                window.vueApp.updateNodeData(window.clickNode.id, {
                    data: {
                        label: this.nodeLabel,
                        type: this.nodeType,
                        sendApi: this.sendApi,
                        apiMethod: this.apiMethod,
                        apiUrl: this.apiUrl,
                        apiParams: this.apiParams,
                        apiComment: this.apiComment
                    }
                });
            } else if (this.nodeType == 'end') {
                window.vueApp.updateNodeData(window.clickNode.id, {
                    data: {
                        label: this.nodeLabel,
                        type: this.nodeType,
                        sendApi: this.sendApi,
                        apiMethod: this.apiMethod,
                        apiUrl: this.apiUrl,
                        apiParams: this.apiParams,
                        apiComment: this.apiComment
                    }
                });
            } else if (this.nodeType == 'single') {
                window.vueApp.updateNodeData(window.clickNode.id, {
                    data: {
                        label: this.nodeLabel,
                        type: this.nodeType,
                        sameName: this.sameName,
                        approverType: this.approverType,
                        roleId: this.roleId,
                        userId: this.userId,
                        fieldName: this.fieldName,
                        specialUser: this.specialUser,
                        areaAuto: this.areaAuto,
                        canSkip: this.canSkip,
                        sendApi: this.sendApi,
                        apiMethod: this.apiMethod,
                        apiUrl: this.apiUrl,
                        apiParams: this.apiParams,
                        apiComment: this.apiComment
                    }
                });
            } else if (this.nodeType == 'parallel' || this.nodeType == 'or') {
                window.vueApp.updateNodeData(window.clickNode.id, {
                    data: {
                        type: this.nodeType,
                        approverType: this.approverType,
                        roles: this.roles,
                        modelName: this.modelName,
                        fieldName: this.fieldName,
                        sendApi: this.sendApi,
                        apiMethod: this.apiMethod,
                        apiUrl: this.apiUrl,
                        apiParams: this.apiParams,
                        apiComment: this.apiComment
                    }
                });
            } else if (this.nodeType == 'conditional') {
                window.vueApp.updateNodeData(window.clickNode.id, {
                    data: {
                        label: this.nodeLabel,
                        type: this.nodeType,
                        conditionSource: this.conditionSource,
                        conditionField: this.conditionField,
                        apiMethod: this.apiMethod,
                        apiUrl: this.apiUrl,
                        apiParams: this.apiParams,
                        apiComment: this.apiComment,
                        conditions: this.conditions
                    }
                });
                // 同步將 label 寫入 edge 的 data.text
                const flow = window.vueApp.getFlow();
                this.conditions.forEach(cond => {
                    const edge = flow.edges.find(e => e.id === cond.id);
                    window.vueApp.updateEdgeText(edge.id, cond.label);
                });
            } else if (this.nodeType == 'decision') {
                window.vueApp.updateNodeData(window.clickNode.id, {
                    data: {
                        label: this.nodeLabel,
                        type: this.nodeType,
                    }
                });
            } else if (this.nodeType == 'api') {
                window.vueApp.updateNodeData(window.clickNode.id, {
                    data: {
                        label: this.nodeLabel,
                        type: this.nodeType,
                        sendApi: true,
                        apiMethod: this.apiMethod,
                        apiUrl: this.apiUrl,
                        apiParams: this.apiParams,
                        apiComment: this.apiComment,
                    }
                });
            }
            const modal = this.$el.closest('[id^="modal-"]');
            if (modal) {
                GlobalModal.destroyById(modal.id);
            }
        }
    }
}