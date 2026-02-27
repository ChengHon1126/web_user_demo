//載入Table共用模組
import { initMixin } from "@/initMixin.js";
import { formMixin } from "@/formMixin.js";
import { tableMixin } from "@/tableMixin.js";
window.app = function () {
    return {
        ...tableMixin(),
        //全域搜尋欄位
        searchFields: [
            { field: "Job", type: "like" },
            { field: "host", type: "like" },
            { field: "job_name", type: "like" },
            { field: "message", type: "like" },
            { field: "exception", type: "like" },
            { field: "updated_by_name", type: "like" },
        ],
        //初始化
        init() {
            // 初始化所有
            this.createTable(`/admin/schedule_job_log/data`);
        },
        //設置欄位
        setColumns() {
            const formatDate = (v) => {
                return v ? v.substring(0, 16) : ""; // 2026-01-19 15:20
            };
            // 狀態標籤
            const statusBadge = (status) => {
                switch (status) {
                    case "success":
                        return `<span class="text-green-600">成功</span>`;
                    case "failed":
                        return `<span class="text-red-600">失敗</span>`;
                    case "running":
                        return `<span class="text-blue-600">執行中</span>`;
                    default:
                        return `<span class="text-gray-500">${status ?? ""}</span>`;
                }
            };

            return [
                {
                    title: "處理狀態 / 操作",
                    field: "handle_status",
                    width: 120,
                    hozAlign: "center",
                    headerFilter: "list",
                    headerFilterParams: {
                        values: [
                            { value: "", label: "全部" },
                            { value: "pending", label: "待處理" },
                            { value: "processing", label: "處理中" },
                            { value: "handled", label: "已處理" },
                        ],
                        clearable: true,
                    },
                    formatter: function (cell) {
                        const row = cell.getRow().getData();
                        const value = cell.getValue();

                        // 如果排程已成功，直接顯示空
                        if (row.status === "success" || row.handle_status == "")
                            return "";

                        // 處理顏色文字對應
                        let text = "";
                        let btnClass = "";
                        switch (value) {
                            case "pending":
                                text = "待處理";
                                btnClass = "btnZ-error";
                                break;
                            case "processing":
                                text = "處理中";
                                btnClass = "btnZ-warning";
                                break;
                            case "handled":
                                text = "已處理";
                                btnClass = "btnZ-accent";
                                break;
                            default:
                                text = "待處理";
                                btnClass = "btnZ-error";
                        }

                        // 如果已處理，顯示按鈕但不給點擊編輯
                        if (value === "handled") {
                            return `<div class="btnZ-group">
                                <button class="${btnClass}" onclick="window.editJobLog('${row.id}')">${text}</button>
                                </div>`;
                        }

                        // 其他狀態可以點擊編輯
                        return `<div class="btnZ-group">
                            <button class="${btnClass}" onclick="window.editJobLog('${row.id}')">${text}</button>
                        </div>`;
                    },
                },

                {
                    title: "Job Key",
                    field: "job_key",
                    width: 180,
                    tooltip: true,
                    headerFilter: "input",
                    formatter: function (cell) {
                        const v = cell.getValue() || "";
                        return `
                            <div class="truncate max-w-[180px]" title="${v}">
                                ${v}
                            </div>
                        `;
                    },
                },
                {
                    title: "主機",
                    field: "host",
                    headerFilter: "input",
                    width: 80,
                },
                {
                    title: "工作名稱",
                    field: "job_name",
                    headerFilter: "input",
                    width: 250,
                    tooltip: true,
                    formatter: function (cell) {
                        const v = cell.getValue() || "";
                        return `
                            <div class="truncate max-w-[250px]" title="${v}">
                                ${v}
                            </div>
                        `;
                    },
                },
                {
                    title: "排程狀態",
                    field: "status",
                    width: 60,
                    hozAlign: "center",
                    formatter: function (cell) {
                        return statusBadge(cell.getValue());
                    },
                    headerFilter: "list",
                    headerFilterParams: {
                        values: [
                            { value: "", label: "全部" },
                            { value: "success", label: "成功" },
                            { value: "failed", label: "失敗" },
                            { value: "running", label: "執行中" },
                        ],
                        clearable: true,
                    },
                },
                {
                    title: "開始時間",
                    field: "started_at",
                    width: 130,
                    formatter: function (cell) {
                        return formatDate(cell.getValue());
                    },
                },
                {
                    title: "結束時間",
                    field: "finished_at",
                    width: 130,
                    formatter: function (cell) {
                        return formatDate(cell.getValue());
                    },
                },
                {
                    title: "是否重啟",
                    field: "retried",
                    width: 110,
                    hozAlign: "center",
                    formatter: function (cell) {
                        const row = cell.getRow().getData();

                        if (!row.retried) {
                            return `<span class="text-gray-500"></span>`;
                        }

                        const time = row.retried_at
                            ? row.retried_at.substring(0, 16)
                            : "";

                        return `
                            <div class="text-green-600 font-semibold leading-tight">
                                是
                                ${time ? `<div class="text-xs text-gray-500">${time}</div>` : ""}
                            </div>
                        `;
                    },
                },
                {
                    title: "處理訊息",
                    field: "message",
                    width: 250,
                    tooltip: true,
                    formatter: function (cell) {
                        const v = cell.getValue() || "";
                        return `
                              <div class="whitespace-pre-line">${v}</div>
                        `;
                    },
                },
                {
                    title: "錯誤訊息",
                    field: "exception",
                    width: 300,
                    tooltip: function (cell) {
                        return cell.getValue() || "";
                    },
                    formatter: function (cell) {
                        const v = cell.getValue() || "";

                        if (!v) {
                            // 沒訊息就回傳空白 div，不用 cursor / hover
                            return `<div class="text-xs text-gray-500">&nbsp;</div>`;
                        }

                        const escaped = v
                            .replace(/&/g, "&amp;")
                            .replace(/</g, "&lt;")
                            .replace(/>/g, "&gt;");

                        return `
                            <div
                                class="text-xs text-gray-700 whitespace-pre-wrap break-all cursor-pointer line-clamp-3 hover:text-gray-900"
                                onclick="this.classList.toggle('line-clamp-3')"
                                title="點擊展開 / 收合"
                            >
                                ${escaped}
                            </div>
                        `;
                    },
                },

                {
                    title: "處理人員/時間",
                    field: "updated_by_name",
                    width: 120,
                    hozAlign: "center",
                    formatter: function (cell) {
                        const row = cell.getRow().getData();
                        const user = row.updated_by_name || "";
                        const time = row.updated_at
                            ? row.updated_at.substring(0, 16)
                            : "";

                        if (user !== "") {
                            return `
                            <div class="leading-tight">
                                <div class="font-medium">${user}</div>
                                <div class="text-gray-500 text-sm">${time}</div>
                            </div>
                        `;
                        } else {
                            return "";
                        }
                    },
                },
            ];
        },
    };
};
window.form = function (isReadonly = false) {
    return {
        ...formMixin(),

        // 新增 isReadonly
        isReadonly: isReadonly,

        parentValue: "-1",
        init() {},
        // 定義驗證規則
        rules() {
            return {};
        },
        //發送表單
        async submit(e) {
            if (this.isReadonly) return; // 只讀不送出
            await this.submitForm("/admin/schedule_job_log/update", {
                validation: this.rules(),
            });
        },
    };
};

window.editJobLog = function (id) {
    // 載入 modal
    GlobalModal.load(`/admin/schedule_job_log/${id}/edit`, { width: "auto" });

    // 使用 MutationObserver 監聽 modal DOM 是否已經加入
    const observer = new MutationObserver(() => {
        const restartInput = document.querySelector("#retried_at");
        if (restartInput) {
            // 初始化 Flatpickr
            flatpickr("#retried_at", {
                enableTime: true, // 啟用時間
                time_24hr: true, // 24 小時制
                dateFormat: "Y-m-d H:i", // 表單送出值
                altInput: true, // 顯示給使用者的欄位
                altFormat: "Y-m-d H:i", // 使用者看到的格式
                allowInput: true, // 允許手動輸入
                minuteIncrement: 5, // 分鐘間隔
            });

            // 初始化完成後停止監聽
            observer.disconnect();
        }
    });

    // 監聽整個 body 的子節點變化
    observer.observe(document.body, { childList: true, subtree: true });
};
