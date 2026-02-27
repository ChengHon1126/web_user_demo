import { initMixin } from '@/initMixin.js';
window.flowModal = function () {
    return {
        ...initMixin(),
        comment: window.flowComment || '',
        comment_attachments: [],
        backToStepId: '',
        backType: 1,
        user: '',
        users: [],
        autoClose: JSON.parse(localStorage.getItem('flowAutoClose') || 'false'),
        autoImpersonate: JSON.parse(localStorage.getItem('flowAutoImpersonate') || 'false'),
        //autoClose: false,
        init() {
            this.$nextTick(() => {
                const select = this.$refs.backToStepId;
                if (select && select.options.length > 0) {
                    // 取得第一個 option 的 value
                    const firstValue = select.options[0].value;
                    // 設定到你的變數
                    this.backToStepId = firstValue;
                }
                this.initFilePond();
                this.initSelect({}, 'select.tomselect_flow');
            });
        },
        //自動關閉視窗
        setAutoClose(val) {
            this.autoClose = val;
            window.flowAutoClose = this.autoClose
            localStorage.setItem('flowAutoClose', JSON.stringify(val));
        },
        setAutoImpersonate(val) {
            this.autoImpersonate = val;
            window.autoImpersonate = val;
            localStorage.setItem('flowAutoImpersonate', JSON.stringify(val));
        },
    }
}