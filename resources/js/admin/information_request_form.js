//載入Table共用模組
import { initMixin } from "@/initMixin.js";
import { formMixin } from "@/formMixin.js";
import { tableMixin } from "@/tableMixin.js";
window.app = function () {
    return {
        ...tableMixin(),
        //全域搜尋欄位
        searchFields: [
            { field: "dept_name", type: "like" },
            { field: "name", type: "like" },
            { field: "doc_subject", type: "like" },
            { field: "it_name", type: "like" },
        ],
        // 用來暫存 table 資料
        dataCache: [],
        // 初始化
        init() {
            // 建立 table
            this.createTable(`/admin/information_request_form/data`);

            // 等 table 元素渲染完成後
            // 假設 this.table 是 Tabulator instance
            if (this.table) {
                this.table.on("dataLoaded", (data) => {
                    this.dataCache = data; // 存資料
                    // console.log("table 資料暫存完成", this.dataCache);
                });
            }
            // 註冊按鈕事件
            const btnExport = document.getElementById("btnExport");
            if (btnExport) {
                btnExport.addEventListener("click", () => {
                    // 用 this.dataCache 做統計
                    const data = this.dataCache;

                    if (!data.length) {
                        notyf.error("目前沒有資料可以統計！");
                        return;
                    }
                    // window.showStatistics(data);
                    this.viewDetail();
                });
            }
        },
        // 取得暫存資料
        getCachedData() {
            return this.dataCache;
        },
        // 顯示統計視窗
        viewDetail() {
            const params =
                new URLSearchParams(this.table.options.ajaxParams).toString();
            // 將篩選日期帶入
            GlobalModal.load(
                `/admin/information_request_form/statistics?${params}`,
                {
                    width: "80vw",
                },
            );
        },
        //設置欄位
        setColumns() {
            // 下拉選單：承辦人員
            const informationUsers = {
                M0225: "洪梓誠",
                M0413: "簡名彥",
                M0468: "黃翔國",
                M0469: "彭俊彬",
                M0482: "張碧涵",
                M0514: "陳南宏",
                M0539: "郭嘉元",
            };

            // 狀態標籤
            const statusBadge = (status_name) => {
                switch (status_name) {
                    case "已通過":
                        return `<span class="text-green-600">${status_name}</span>`;
                    case "已駁回":
                        return `<span class="text-red-600">${status_name}</span>`;
                    case "審核中":
                        return `<span class="text-blue-600">${status_name}</span>`;
                    default:
                        return `<span class="text-gray-500">${status_name ?? ""}</span>`;
                }
            };

            return [
                {
                    title: "處理狀態",
                    field: "finish_time",
                    width: 100,
                    formatter: function (cell) {
                        const rowData = cell.getRow().getData();
                        const finishTime = rowData.finish_time; // 完成時間
                        const statusName = rowData.status_name; // 狀態名稱
                        const cancelTime = rowData.cancel_time; // 作廢時間
                        // 1️⃣ 已駁回
                        if (statusName === "已駁回") {
                            return "<span class='text-yellow-600'>駁回處理中</span>";
                        }

                        // 2️⃣ 已作廢
                        if (statusName === "已作廢") {
                            return `
                                <span class="text-gray-500">
                                    已作廢<br>
                                    <small>${cancelTime ?? "-"}</small>
                                </span>
                            `;
                        }

                        // 3️⃣ 已處理
                        if (finishTime) {
                            return `
                                <span class="text-green-600">
                                    已處理<br>
                                    <small>${finishTime}</small>
                                </span>
                            `;
                        }

                        // 4️⃣ 處理中
                        return "<span class='text-yellow-600'>處理中</span>";
                    },

                    headerFilter: "list",
                    headerFilterParams: {
                        values: [
                            { label: "已處理", value: "已處理" },
                            { label: "處理中", value: "處理中" },
                            { label: "駁回處理中", value: "駁回處理中" },
                            { label: "已作廢", value: "已作廢" },
                        ],
                        clearable: true,
                    },

                    headerFilterFunc: function (
                        headerValue,
                        rowValue,
                        rowData,
                    ) {
                        const statusName = rowData.status_name;

                        if (headerValue === "已處理") {
                            return (
                                rowData.finish_time != null &&
                                statusName !== "已作廢"
                            );
                        }

                        if (headerValue === "處理中") {
                            return (
                                !rowData.finish_time &&
                                statusName !== "已駁回" &&
                                statusName !== "已作廢"
                            );
                        }

                        if (headerValue === "駁回處理中") {
                            return statusName === "已駁回";
                        }

                        if (headerValue === "已作廢") {
                            return statusName === "已作廢";
                        }

                        return true;
                    },
                },
                ,
                {
                    title: "建立日期",
                    field: "start_date2",
                    width: 100,
                    hozAlign: "center",
                    formatter: function (cell) {
                        let start = cell.getValue();
                        return start;
                    },
                },
                {
                    title: "部門",
                    field: "dept_name",
                    width: 120,
                },
                {
                    title: "發起人",
                    field: "name",
                    width: 80,
                },
                {
                    title: "主旨",
                    field: "doc_subject",
                    headerFilter: "input",
                    width: 350,
                    tooltip: true,
                    formatter: function (cell) {
                        const v = cell.getValue() || "";
                        // return `<div class="truncate max-w-[350px]" title="${v}">${v}</div>`;
                        return `<div title="${v}" class="tsmall">${v}</div>`;
                    },
                },

                {
                    title: "承辦人員",
                    field: "it_name",
                    width: 80,
                    headerFilter: "list",
                    headerFilterParams: {
                        values: Object.entries(informationUsers).map(
                            ([key, label]) => ({
                                value: label,
                                label: label,
                            }),
                        ),
                        clearable: true,
                    },
                },

                {
                    title: "待簽狀態",
                    field: "status_name",
                    width: 80,
                    hozAlign: "center",
                    formatter: function (cell) {
                        return statusBadge(cell.getValue());
                    },
                },
                {
                    title: "連結",
                    field: "url",
                    width: 120,
                    hozAlign: "center",
                    formatter: function (cell) {
                        const v = cell.getValue();
                        return v
                            ? `<div class="btnZ-group">
                                <a href="${v}" target="_blank" rel="noopener noreferrer">
                                    <button class="btnZ-primary" data-url="${v}">查看單據</button>
                                </a>
                               </div>`
                            : "";
                    },
                },
            ];
        },
    };
};
// 表單功能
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

// 統計顯示功能(棄用)
window.showStatistics = function (data) {
    if (!data || data.length === 0) {
        notyf.error("暫存資料為空！");
        return;
    }

    const excludedUsers = ["陳南宏"];

    // 建立統計：user -> dept -> { total, finished }
    const stats = {};
    const deptTotals = {}; // 每個部門總統計
    let totalTasks = 0;
    let totalFinished = 0;

    data.forEach((row) => {
        const user = row.it_name || "未指定";
        const dept = row.dept_name || "未指定部門";

        // if (excludedUsers.includes(user)) return;

        if (!stats[user]) stats[user] = {};
        if (!stats[user][dept]) stats[user][dept] = { total: 0, finished: 0 };
        stats[user][dept].total++;
        if (row.finish_time) stats[user][dept].finished++;

        if (!deptTotals[dept]) deptTotals[dept] = { total: 0, finished: 0 };
        deptTotals[dept].total++;
        if (row.finish_time) deptTotals[dept].finished++;

        totalTasks++;
        if (row.finish_time) totalFinished++;
    });

    // 生成表格 HTML（使用 Tailwind/daisyUI class）
    let tableHtml = `<table class="table-auto w-full text-left border border-gray-200 rounded-lg overflow-hidden">
        <thead class="bg-gray-100">
            <tr>
                <th class="px-4 py-2">承辦人</th>
                <th class="px-4 py-2">完成率</th>
                <th class="px-4 py-2">完成數 / 總數</th>
            </tr>
        </thead>
        <tbody>`;

    Object.entries(stats).forEach(([user, depts]) => {
        const userTotal = Object.values(depts).reduce(
            (acc, d) => ({
                total: acc.total + d.total,
                finished: acc.finished + d.finished,
            }),
            { total: 0, finished: 0 },
        );
        const userRate = ((userTotal.finished / userTotal.total) * 100).toFixed(
            1,
        );

        // 主列
        tableHtml += `
        <tr class="hover:bg-gray-50 cursor-pointer" data-user="${user}">
            <td class="px-4 py-2 font-medium">${user}</td>
            <td class="px-4 py-2 w-1/2">
                <progress class="progress progress-success w-full" value="${userTotal.finished}" max="${userTotal.total}"></progress>
                <span class="text-sm">${userRate}%</span>
            </td>
            <td class="px-4 py-2">${userTotal.finished} / ${userTotal.total}</td>
        </tr>`;

        // 隱藏子列（部門細節）
        tableHtml += `
        <tr class="user-detail hidden bg-gray-50" data-user="${user}">
            <td colspan="3" class="p-0">
                <table class="table w-full">
                    <thead class="bg-gray-200">
                        <tr>
                            <th class="px-2 py-1">部門</th>
                            <th class="px-2 py-1">完成率</th>
                            <th class="px-2 py-1">完成數 / 總數</th>
                        </tr>
                    </thead>
                    <tbody>`;

        Object.entries(depts).forEach(([dept, { total, finished }]) => {
            const rate = ((finished / total) * 100).toFixed(1);
            tableHtml += `
                <tr>
                    <td class="px-2 py-1">${dept}</td>
                    <td class="px-2 py-1 w-1/2">
                        <progress class="progress progress-primary w-full" value="${finished}" max="${total}"></progress>
                        <span class="text-xs">${rate}%</span>
                    </td>
                    <td class="px-2 py-1">${finished} / ${total}</td>
                </tr>`;
        });

        tableHtml += `</tbody></table></td></tr>`;
    });

    // 總完成率列
    const totalRate = totalTasks
        ? ((totalFinished / totalTasks) * 100).toFixed(1)
        : 0;
    tableHtml += `
    <tr class="bg-gray-100 font-bold cursor-pointer" data-user="__total__">
        <td class="px-4 py-2">總完成率</td>
        <td class="px-4 py-2 w-1/2">
            <progress class="progress progress-primary w-full" value="${totalFinished}" max="${totalTasks}"></progress>
            <span class="text-sm">${totalRate}%</span>
        </td>
        <td class="px-4 py-2">${totalFinished} / ${totalTasks}</td>
    </tr>`;

    // 總覽子列
    tableHtml += `
    <tr class="user-detail hidden bg-gray-50" data-user="__total__">
        <td colspan="3" class="p-0">
            <table class="table w-full">
                <thead class="bg-gray-200">
                    <tr>
                        <th class="px-2 py-1">部門</th>
                        <th class="px-2 py-1">完成率</th>
                        <th class="px-2 py-1">完成數 / 總數</th>
                    </tr>
                </thead>
                <tbody>`;

    Object.entries(deptTotals).forEach(([dept, { total, finished }]) => {
        const rate = ((finished / total) * 100).toFixed(1);
        tableHtml += `
            <tr>
                <td class="px-2 py-1">${dept}</td>
                <td class="px-2 py-1 w-1/2">
                    <progress class="progress progress-primary w-full" value="${finished}" max="${total}"></progress>
                    <span class="text-xs">${rate}%</span>
                </td>
                <td class="px-2 py-1">${finished} / ${total}</td>
            </tr>`;
    });

    tableHtml += `</tbody></table></td></tr>`;
    tableHtml += `</tbody></table>`;

    // 建立 daisyUI modal
    const modal = document.createElement("div");
    modal.id = "statisticsModal";
    modal.className =
        "fixed inset-0 bg-black/50 flex items-center justify-center z-50";
    modal.innerHTML = `
        <div class="bg-base-100 rounded-lg shadow-xl w-11/12 max-w-3xl max-h-[80vh] overflow-auto relative p-6">
            <button class="btn btn-sm btn-circle btn-ghost absolute top-4 right-4" id="closeModal">✕</button>
            <h3 class="text-xl font-bold mb-4">IT完成率（依部門展開）</h3>
            ${tableHtml}
        </div>
    `;
    document.body.appendChild(modal);

    // 點擊關閉
    modal
        .querySelector("#closeModal")
        .addEventListener("click", () => modal.remove());
    modal.addEventListener("click", (e) => {
        if (e.target === modal) modal.remove();
    });

    // 點擊展開/收合
    modal.querySelectorAll("tr[data-user]").forEach((row) => {
        row.addEventListener("click", () => {
            const user = row.dataset.user;
            modal
                .querySelectorAll(`.user-detail[data-user="${user}"]`)
                .forEach((r) => r.classList.toggle("hidden"));
        });
    });
};