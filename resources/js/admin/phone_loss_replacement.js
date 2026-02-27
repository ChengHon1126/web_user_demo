import { initMixin } from '@/initMixin.js';
import { formMixin } from '@/formMixin.js';
import { flowMixin } from '@/flowMixin.js';
window.form = function () {
    return {
        ...initMixin(),
        ...formMixin(),
        ...flowMixin(),
        reasons: [],     // 多選：['lost','screen_broken',...]
        method: '',     // 單選：'payroll_deduction' 或 'pay_finance'
        note: '',
        amount: null,
        submitting: false,
        error: '',
        success: '',
        itUserId: null,
        init() {
            // 設定新建 URL
            this.createUrl = '/approval/phone_loss_replacement';
            // 設定是否需要明細
            this.requireDetails = false;
            // 初始化所有
            this.initBase();
        },
        // 定義驗證規則
        rules() {
            const rules = {
                sales_id: [
                    { type: 'required', message: '必填欄位' },
                ],
                warehouse_id: [
                    { type: 'required', message: '必填欄位' },
                ],
                change_reason: [
                    { type: 'required', message: '必填欄位' }
                ],
            };
            return rules;
        },
    }
}