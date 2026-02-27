//Table共用模組 (請勿自行更改)
export function tableMixin() {
    return {
        table: null,
        tableName: '',
        detailTable: null,
        detailTables: {}, // 儲存多個 detailTable 狀態
        ajaxURL: null,
        ajaxParams: {},
        ajaxParamsPlus: {},
        lastController: null,
        showLoading: false,
        showHeaderFilter: false,
        showAdvanceFilter: false,
        tableType: 'list',// list, report, form
        dateType: 'month',
        dateOnly: ['month', 'none', 'over', 'year', 'date', 'dayrange', 'startdate', 'enddate'],
        dateDefault: window.$data?.defaultDate || '',
        dateField: '',
        dateFilterType: 'ajax',//frontend, ajax
        dateValue: '',
        zoomLevel: 1,
        advanceParams: {},
        useBackendExcel: false,
        fp: null,
        //初始化Table
        createTable(ajaxURL, options = {}) {
            //
            if (this.$refs.datepicker) {
                this.initFlatpickr();
                const value = this.$refs.datepicker.value;
                if (this.dateType == 'dayrange') {
                    const [start, end] = value.split(' 到 ');
                    const startDate = new Date(start);
                    const endDate = new Date(end);
                    this.ajaxParamsPlus = { ...this.ajaxParams, start: startDate, end: endDate };
                } else if (this.dateType == 'month') {
                    this.ajaxParamsPlus = { ...this.ajaxParams, month: value };
                }
            }
            if (this.$refs.dataType) {
                this.ajaxParamsPlus = { ...this.ajaxParamsPlus, type: this.dataType };
            }
            if (this.$refs.dateFieldDiv) {
                this.ajaxParamsPlus = { ...this.ajaxParamsPlus, field: this.dateField };
            }
            this.ajaxURL = ajaxURL;
            const opts = this.getTableOptions(options);
            if (this.tableName) {
                const hidden = JSON.parse(localStorage.getItem(`hiddenCols_${this.tableName}`) || "[]");
                if (opts.columns) {
                    opts.columns = opts.columns.map(col => {
                        if (hidden.includes(col.field)) {
                            return { ...col, visible: false }; // 一開始就隱藏
                        }
                        return col;
                    });
                }
            }
            this.table = new Tabulator(this.$refs.table, opts);
            this.setTable();
            if (typeof this.mounted === 'function') {
                this.mounted();
            }
 
            this.$nextTick(() => {
                if (this.$refs.table) {
                    const tableEl = this.$refs.table.closest('.tabulator');
                    if (tableEl) {
                        tableEl.classList.toggle('show-header-filter', this.showHeaderFilter);
                        if (this.$refs.headerFilterCheckbox) {
                            this.$refs.headerFilterCheckbox.checked = this.showHeaderFilter;
                        }
                    }
                }
            });
        },
        /* createDetail(ajaxURL, options = {}, name = 'detailTable') {
            this.ajaxURL = ajaxURL;
            this[name] = new Tabulator(this.$refs[name], this.getTableOptions(options));
            //this.setTable();
        }, */
        createDetail(ajaxURL, options = {}, name = 'detailTable') {
            // 為每個 detailTable 建立獨立的狀態
            const tableState = {
                instance: null,
                ajaxURL: ajaxURL,
                ajaxParams: options.ajaxParams || {},
                lastController: null,
                showLoading: false,
            };

            // 建立獨立的 AJAX 請求函數
            const ajaxRequestFunc = () => {
                if (tableState.lastController) {
                    tableState.lastController.abort();
                }

                tableState.lastController = new AbortController();

                let url = tableState.ajaxURL;
                const paramsStr = new URLSearchParams(tableState.ajaxParams).toString();
                if (paramsStr) {
                    url += "?" + paramsStr;
                }

                return fetch(url, {
                    method: "GET",
                    signal: tableState.lastController.signal,
                })
                    .then(response => {
                        if (!response.ok) throw new Error("Network response was not ok");
                        return response.json();
                    })
                    .finally(() => {
                        tableState.lastController = null;
                    });
            };

            // 合併預設選項
            const detailOptions = {
                ajaxURL: tableState.ajaxURL,
                ajaxParams: tableState.ajaxParams,
                ajaxRequestFunc: ajaxRequestFunc,
                virtualDom: true,
                renderHorizontal: "virtual",
                columnDefaults: { 
                    hozAlign: "center", 
                    vertAlign: "middle", 
                    headerSort: true, 
                    headerSortStartingDir: "desc" 
                },
                columnHeaderVertAlign: "middle",
                hozAlign: "center",
                headerFilterLiveFilterDelay: 0,
                layout: "fitColumns",
                height: "100%",
                placeholder: "無資料",
                columns: options.columns || this.setColumns(),
                ...options,
                // 強制覆蓋 ajaxRequestFunc
                //ajaxRequestFunc: ajaxRequestFunc
            };

            // 建立 Tabulator 實例
            tableState.instance = new Tabulator(this.$refs[name], detailOptions);
            
            // 儲存狀態
            this.detailTables[name] = tableState;
            
            // 也掛在 this 上方便存取
            this[name] = tableState.instance;

            // 設置筆數顯示
            this.setDetailTableNum(name);

            return tableState.instance;
        },
        /**
         * 設置 detailTable 的筆數顯示
         */
        setDetailTableNum(name) {
            const numRef = `${name}Num`;
            if (this.$refs[numRef]) {
                const table = this.detailTables[name]?.instance;
                if (table) {
                    ['dataLoaded', 'dataFiltered', 'dataSorted'].forEach(event => {
                        table.on(event, () => {
                            this.$nextTick(() => {
                                const count = table.getDataCount("active");
                                this.$refs[numRef].innerText = `共${count}筆`;
                            });
                        });
                    });
                }
            }
        },
        getTableOptions(otherOptions = {}) {
            let headerSort = true;
            if (this.tableType == 'report') {
                headerSort = false;
            }
            return {
                ajaxURL: this.ajaxURL,
                ajaxParams: this.ajaxParamsPlus,
                ajaxRequestFunc: this.ajaxRequestFunc.bind(this),
                virtualDom: true,
                renderHorizontal: "virtual",
                //renderVerticalBuffer: 50,
                columnDefaults: { hozAlign: "center", vertAlign: "middle", headerSort: headerSort, headerSortStartingDir: "desc" },
                columnHeaderVertAlign: "middle",
                hozAlign: "center",
                headerFilterLiveFilterDelay: 0,
                layout: "fitColumns",
                height: "100%",
                placeholder: "無資料",
                /* pagination:true,
                paginationSize:23,
                paginationCounter : "rows",
                locale:true, */
                columns: this.setColumns(),
                ...otherOptions
            };
        },
        //設定Table
        setTable() {
            //全域搜尋
            if (this.$refs.search) {
                /* this.$refs.search.addEventListener('input', (e) => {
                    const keyword = e.target.value.trim();
                    //設置要篩選的欄位
                    const filters = this.searchFields.map(f => ({
                        field: f.field,
                        type: f.type,
                        value: keyword
                    }));
                    this.table.setFilter([filters]);
                }); */                
                let searchTimer = null;
                let isPasteAction = false; // 標記是否為貼上
                
                // 監聽貼上事件
                this.$refs.search.addEventListener('paste', () => {
                    isPasteAction = true;
                });
                
                this.$refs.search.addEventListener('input', (e) => {
                    const keyword = e.target.value.trim();
                    
                    // 清除之前的計時器
                    clearTimeout(searchTimer);
                    
                    // 貼上時立即執行,打字時延遲 300ms
                    const delay = isPasteAction ? 0 : 800;
                    isPasteAction = false; // 重置標記
                    
                    searchTimer = setTimeout(() => {
                        //設置要篩選的欄位
                        const filters = this.searchFields.map(f => ({
                            field: f.field,
                            type: f.type,
                            value: keyword
                        }));
                        this.table.setFilter([filters]);
                    }, delay);
                });
            }
            //更新筆數
            if (this.$refs.tableNum) {
                ['dataLoaded', 'dataFiltered', 'dataSorted'/* , 'pageLoaded' */].forEach(event => {
                    this.table.on(event, () => {
                        this.$nextTick(() => {
                            const count = this.table.getDataCount("active");
                            this.$refs.tableNum.innerText = `共${count}筆`;
                        });
                    });
                });
            }
        },
        //初始化日期
        initFlatpickr() {
            const datepicker = this.$refs.datepicker;
            if (this.fp) this.fp.destroy();
            if (this.dateType == 'dayrange') {
                datepicker.placeholder = '選擇日期區間';
                datepicker.removeAttribute('disabled');
                this.fp = flatpickr(datepicker, {
                    locale: window.datelocale,
                    mode: "range",
                    dateFormat: "Y-m-d",
                    disableMobile: true,
                    //showMonths: 2,
                    defaultDate: [
                        new Date(new Date().getFullYear(), new Date().getMonth(), 1),//本月第一天
                        new Date(new Date().getFullYear(), new Date().getMonth() + 1, 0)//本月最後一天
                    ],
                    onChange: (selectedDates, dateStr) => {
                        if (selectedDates.length === 2) {
                            if (this.dateFilterType == 'frontend') {
                                this.filterByDate();
                            } else {
                                this.ajaxParamsPlus.start = selectedDates[0]
                                    ? `${selectedDates[0].getFullYear()}-${String(selectedDates[0].getMonth() + 1).padStart(2, '0')}-${String(selectedDates[0].getDate()).padStart(2, '0')}`
                                    : '';
                                this.ajaxParamsPlus.end = selectedDates[1]
                                    ? `${selectedDates[1].getFullYear()}-${String(selectedDates[1].getMonth() + 1).padStart(2, '0')}-${String(selectedDates[1].getDate()).padStart(2, '0')}`
                                    : '';
                                this.refreshTable();
                            }
                        }
                    }
                });
            } else if (this.dateType == 'year') {
                datepicker.placeholder = '年份';
                datepicker.removeAttribute('disabled');
                let defaultYear;
                if (this.dateDefault) {
                    defaultYear = new Date(this.dateDefault).getFullYear();
                } else {
                    defaultYear = new Date().getFullYear(); // 預設當年
                }
                datepicker.value = defaultYear;
                this.ajaxParamsPlus.year = datepicker.value;
            } else if (this.dateType == 'date') {
                datepicker.placeholder = '日期';
                datepicker.removeAttribute('disabled');
                let defaultDate = null
                if (this.dateDefault) {
                    defaultDate = new Date(this.dateDefault);
                } else {
                    defaultDate = new Date(); //今天
                }
                this.fp = flatpickr(datepicker, {
                    locale: window.datelocale,
                    dateFormat: "Y-m-d",
                    disableMobile: true,
                    defaultDate: defaultDate, // 預設今天
                    onChange: (selectedDates, dateStr) => {
                        if (this.dateFilterType == 'frontend') {
                            this.filterByDate();
                        } else {
                            this.ajaxParamsPlus.start = dateStr;
                            this.ajaxParamsPlus.end = dateStr;
                            this.refreshTable();
                        }
                    }
                });
            } else if (this.dateType == 'month') {
                datepicker.placeholder = '選擇月份';
                datepicker.removeAttribute('disabled');
                let defaultDate = null;
                if (this.dateDefault) {
                    defaultDate = new Date(this.dateDefault);
                } else {
                    defaultDate = new Date(new Date().getFullYear(), new Date().getMonth(), 1); //當月
                }
                this.fp = flatpickr(datepicker, {
                    locale: window.datelocale,
                    disableMobile: true,
                    defaultDate: defaultDate,
                    plugins: [new monthSelectPlugin({
                        shorthand: true,
                        dateFormat: "Y-m",
                        altFormat: "F Y",
                        theme: "light"
                    })],
                    onChange: (selectedDates, dateStr) => {
                        if (this.dateFilterType == 'frontend') {
                            this.filterByDate();
                        } else {
                            this.ajaxParamsPlus.month = dateStr;
                            this.refreshTable();
                        }
                    }
                });
            } else if (this.dateType == 'startdate') {
                datepicker.placeholder = '起';
                datepicker.removeAttribute('disabled');
                this.fp = flatpickr(datepicker, {
                    locale: window.datelocale,
                    dateFormat: "Y-m-d",
                    disableMobile: true,
                    defaultDate: new Date(), // 預設今天
                    onChange: (selectedDates, dateStr) => {
                        if (this.dateFilterType == 'frontend') {
                            this.filterByDate();
                        } else {
                            this.ajaxParamsPlus.start = dateStr;
                            this.refreshTable();
                        }
                    }
                });
            } else if (this.dateType == 'enddate') {
                datepicker.placeholder = '迄';
                datepicker.removeAttribute('disabled');
                this.fp = flatpickr(datepicker, {
                    locale: window.datelocale,
                    dateFormat: "Y-m-d",
                    disableMobile: true,
                    defaultDate: new Date(), // 預設今天
                    onChange: (selectedDates, dateStr) => {
                        if (this.dateFilterType == 'frontend') {
                            this.filterByDate();
                        } else {
                            this.ajaxParamsPlus.end = dateStr;
                            this.refreshTable();
                        }
                    }
                });
            } else if (this.dateType == 'over') {
                datepicker.placeholder = '請輸入天數';
                datepicker.value = '30';
                datepicker.removeAttribute('disabled');
                let timer = null;
                datepicker.addEventListener("input", (e) => {
                    clearTimeout(timer);
                    timer = setTimeout(() => {
                        this.ajaxParamsPlus.over = e.target.value;
                        this.refreshTable();
                    }, 300);
                });
            } else if (this.dateType == 'none') {
                datepicker.placeholder = '無';
                datepicker.value = '';
                datepicker.setAttribute('disabled', 'disabled');
            }
        },
        //改寫Tabulator請求邏輯(加入取消機制)
        ajaxRequestFunc() {
            // 取消上一個請求
            if (this.lastController) {
                this.lastController.abort();
            }

            // 建立新的 AbortController
            this.lastController = new AbortController();

            // 組合 URL
            let url = this.ajaxURL;
            const paramsStr = new URLSearchParams(this.ajaxParamsPlus).toString();
            if (paramsStr) {
                url += "?" + paramsStr;
            }

            // 發送請求
            //console.time('fetch');
            return fetch(url, {
                method: "GET",
                signal: this.lastController.signal,
            })
                .then(response => {
                    //console.timeEnd('fetch');
                    if (!response.ok) throw new Error("Network response was not ok");
                    return response.json();
                })
                .finally(() => {
                    // 請求完成後清除控制器
                    this.lastController = null;
                });
        },
        //重新讀取表格 (不知道為何前端渲染有點慢)
        refreshTable() {
            this.showLoading = true;
            this.table.replaceData(this.ajaxURL, this.ajaxParamsPlus)
                .then(() => {
                    this.showLoading = false;
                })
                .catch(error => {
                    this.showLoading = false;
                    if (error.name === 'AbortError') {
                        return;
                    }
                    console.error('表格重新載入失敗:', error);
                });
        },
        //前端篩選日期(停用)
        filterByDate() {
            this.showLoading = true;
            if (this.dateType === 'dayrange') {
                const [start, end] = this.$refs.datepicker.value.split(' 到 ');
                this.table.setFilter("real_contract_arrival_date", ">=", start);
                this.table.addFilter("real_contract_arrival_date", "<=", end);
                /* this.table.setFilter("real_contract_arrival_date", ">=", start);
                this.table.addFilter("real_contract_arrival_date", "<=", end); */

                /* console.log(start,end)
                this.table.setFilter(function(data, filterParams){
                    let date = new Date(data.real_contract_arrival_date);
                    let startDate = new Date(filterParams.start);
                    let endDate = new Date(filterParams.end);
                    return date >= startDate && date <= endDate;
                }, { start: start, end: end }); */
            } else if (this.dateType === 'month') {
                /* const [year, month] = this.$refs.datepicker.value.split("-"); // "2024","06"

                // 該月起始時間
                const start = new Date(year, month-1, 1).getTime() / 1000; // JS timestamp -> 秒
                // 該月結束時間（下月第一天減1秒）
                const end = new Date(year, month, 1).getTime() / 1000 - 1;

                this.table.setFilter(row => row._ts >= start && row._ts <= end); */
                const month = this.$refs.datepicker.value.replace("-", ""); // 格式: 2024-06
                this.table.setFilter(row => row._ym === month);
            }
            this.showLoading = false;
        },
        //設置日期提示
        setDateTip(tip) {
            if (this.$refs.dateTitle) {
                this.$refs.dateTitle.setAttribute('data-tip', tip);
            }
        },
        changeDataType() {
            const value = this.$refs.dataType.querySelector('input[name="type-btns"]:checked').value;
            this.ajaxParamsPlus.type = value;
            this.refreshTable();
        },
        //日期類型切換
        changeField(e) {
            this.dateField = e.target.value;
            this.ajaxParamsPlus.field = this.dateField;
            if (this.dateType == 'none') return;
            this.refreshTable();
        },
        //日期類型切換
        changeType(e) {
            this.dateType = e.target.value;
            this.initFlatpickr();
            if (this.dateFilterType == 'frontend') {
                this.filterByDate();
            } else {
                delete this.ajaxParamsPlus.start;
                delete this.ajaxParamsPlus.end;
                delete this.ajaxParamsPlus.month;
                delete this.ajaxParamsPlus.over;
                if (this.dateType == 'dayrange') {
                    const value = this.$refs.datepicker.value;
                    const [start, end] = value.split(' 到 ');
                    this.ajaxParamsPlus.start = start;
                    this.ajaxParamsPlus.end = end;
                } else if (this.dateType == 'date') {
                    const value = this.$refs.datepicker.value;
                    this.ajaxParamsPlus.start = value;
                    this.ajaxParamsPlus.end = value;
                } else if (this.dateType == 'month') {
                    const value = this.$refs.datepicker.value;
                    this.ajaxParamsPlus.month = value;
                } else if (this.dateType == 'year') {
                    const value = this.$refs.datepicker.value;
                    this.ajaxParamsPlus.year = value;
                } else if (this.dateType == 'startdate') {
                    const value = this.$refs.datepicker.value;
                    this.ajaxParamsPlus.start = value;
                } else if (this.dateType == 'enddate') {
                    const value = this.$refs.datepicker.value;
                    this.ajaxParamsPlus.end = value;
                } else if (this.dateType == 'over') {
                    const value = this.$refs.datepicker.value;
                    this.ajaxParamsPlus.over = value;
                } else if (this.dateType == 'none') {

                }
                this.refreshTable();
            }
        },
        //特殊篩選開關
        toggleAdvanceFilter() {
            this.showAdvanceFilter = !this.showAdvanceFilter;
        },
        searchAdvance() {
            this.ajaxParamsPlus = { ...this.ajaxParamsPlus, ...this.advanceParams };
            this.refreshTable();
            this.showAdvanceFilter = false;
        },
        //前一年
        prev_year() {
            const datepicker = this.$refs.datepicker;
            const currentYear = parseInt(datepicker.value) || new Date().getFullYear();
            datepicker.value = currentYear - 1;
            this.ajaxParamsPlus.year = datepicker.value;
            this.refreshTable();
        },
        //後一年
        next_year() {
            const datepicker = this.$refs.datepicker;
            const currentYear = parseInt(datepicker.value) || new Date().getFullYear();
            datepicker.value = currentYear + 1;
            this.ajaxParamsPlus.year = datepicker.value;
            this.refreshTable();
        },
        //上個月
        prev_month() {
            const date = new Date(this.fp.selectedDates[0].getFullYear(), this.fp.selectedDates[0].getMonth() - 1, 1);
            this.fp.setDate(date, true);
            this.fp.jumpToDate(date);
        },
        //下個月
        next_month() {
            const date = new Date(this.fp.selectedDates[0].getFullYear(), this.fp.selectedDates[0].getMonth() + 1, 1);
            this.fp.setDate(date, true);
            this.fp.jumpToDate(date);
        },
        //前一天
        prev_date() {
            const date = new Date(this.fp.selectedDates[0].getFullYear(), this.fp.selectedDates[0].getMonth(), this.fp.selectedDates[0].getDate() - 1);
            this.fp.setDate(date, true);
            this.fp.jumpToDate(date);
        },
        //後一天
        next_date() {
            const date = new Date(this.fp.selectedDates[0].getFullYear(), this.fp.selectedDates[0].getMonth(), this.fp.selectedDates[0].getDate() + 1);
            this.fp.setDate(date, true);
            this.fp.jumpToDate(date);
        },
        //快速篩選開關
        toggleHeaderFilter(tableName) {
            tableName = tableName || 'table';
            this.showHeaderFilter = !this.showHeaderFilter;
            const tableEl = this.$refs[tableName].closest('.tabulator');
            if (tableEl) {
                tableEl.classList.toggle('show-header-filter', this.showHeaderFilter);
            }
        },
        getHiddenColsKey() {
            return `hiddenCols_${this.tableName}`;
        },
        getHiddenCols() {
            try {
                return JSON.parse(localStorage.getItem(this.getHiddenColsKey()) || '[]');
            } catch (e) {
                return [];
            }
        },
        //顯示/隱藏欄位
        openVisibility() {
            const defs = this.table.getColumnDefinitions();
            const hidden = this.getHiddenCols();
            this.columns = defs.map(col => ({
                field: col.field,
                title: col.title ? col.title.replace(/<[^>]+>/g, '') : '',
                //title: col.title ? col.title.replace(/<br\s*\/?>/gi, ' ') : '',
                //visible: col.visible !== false, // 預設顯示
                visible: !hidden.includes(col.field),
            }));
            //window.visibility = e.node;
            GlobalModal.load(`/visibility?t=${this.tableName}`, {
                width: '600px',
            });
        },
        //確認顯示隱藏欄位
        confirmVisibility() {
            this.setVisibilityColumn();
            GlobalModal.close(this.$el);
        },
        setVisibilityColumn() {
            const hidden = this.columns
                .filter(c => !c.visible)
                .map(c => c.field);

            // 存到 localStorage
            localStorage.setItem(`hiddenCols_${this.tableName}`, JSON.stringify(hidden));

            // 套用到表格
            this.columns.forEach(c => {
                if (!c.field) return;
                const col = this.table.getColumn(c.field);
                if (col) {
                    if (c.visible) {
                        col.show();
                    } else {
                        col.hide();
                    }
                }
            });
        },
        col_selectAll() {
            this.columns.forEach(c => c.visible = true);
        },
        col_clearAll() {
            this.columns.forEach(c => c.visible = false);
        },
        col_setDefaults(type) {
            if (type == '大日程生產') {
                this.columns.forEach(c => {
                    const checkFields = [
                        "operation",
                        "contractno",
                        "facilityno",
                        "facility_temp_no",
                        "custom",
                        "contractno_type",
                        "renovate_name",
                        "spec",
                        "area",
                        "facility_area",
                        "address",
                        //'real_address',
                        "site_survey_status",
                        "site_survey_contact_verify_at",
                        "contract_date",
                        "contract_arrival_date",
                        "prattford_order_date",
                        "shengguanok_status_file_upload_at",
                        "production_notice_date",
                        "pre_production_date",
                        "shipping_date",
                        "estimated_departure_date",
                        "estimated_shipping_schedule_date",
                        "actual_tofactory_date",
                        "real_contract_arrival_date",
                        "real_arrival_date",
                        "gongwuok",
                        "yingyeok",
                        "shejiok",
                        "shengguanok"
                    ];
                    c.visible = checkFields.includes(c.field);
                });
            } else if (type == '大日程工務') {
                this.columns.forEach(c => {
                    const checkFields = [
                        "operation",
                        "contractno",
                        "facilityno",
                        "custom",
                        "contractno_type",
                        "renovate_name",
                        "facility_area",
                        "install_team",
                        "contract_date",
                        "install_outsourcer",
                        "install_outsourcer_date",
                        "estimate_install_start_date",
                        "install_start_date",
                        "install_end_date",
                        "tryrun_team",
                        "tryrun_outsourcer",
                        "tryrun_outsourcer_date",
                        "estimate_tryrun_start_date",
                        "tryrun_start_date",
                        "tryrun_end_date",
                        "install_qc_date",
                        "install_end_qc_date",
                        "qc_date",
                        "end_qc_date",
                        "official_check_date",
                        "delivery_date",
                        "facility_transfer_date",
                        "facility_transfer_type"
                    ];
                    c.visible = checkFields.includes(c.field);
                });
            }
        },
        //下載Excel
        async downloadExcel() {
            const title = this.$refs.title ? this.$refs.title.innerText : '資料';
            // 檢查是否使用後端下載
            if (this.useBackendExcel == false) {
                // 使用原本的前端下載方式
                this.table.download("xlsx", `${title}.xlsx`, { sheetName: title, compress: false });
            } else {
                // 使用後端下載
                try {
                    // 顯示載入中
                    Swal.fire({
                        title: '正在產生 Excel 檔案...',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        showConfirmButton: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // 準備下載 URL，使用目前的 ajaxURL 作為基礎
                    let downloadURL = this.ajaxURL;
                    /* dd(downloadURL);
                    return; */

                    // 如果 ajaxURL 不是完整的 URL，則加上 /excel 後綴
                    /* if (!downloadURL.includes('/excel')) {
                        downloadURL = downloadURL.replace(/\/$/, '') + '/excel';
                    } */

                    // 合併所有參數
                    const allParams = {
                        ...this.ajaxParams,
                        ...this.ajaxParamsPlus,
                        excel: 1,
                        //title: title // 傳遞標題給後端
                    };

                    // 建立下載參數
                    const params = new URLSearchParams();
                    Object.keys(allParams).forEach(key => {
                        if (allParams[key] !== null && allParams[key] !== undefined && allParams[key] !== '') {
                            params.append(key, allParams[key]);
                        }
                    });

                    // 發送請求下載檔案
                    const response = await fetch(`${downloadURL}?${params.toString()}`, {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });

                    if (!response.ok) {
                        throw new Error(`HTTP 錯誤！狀態：${response.status}`);
                    }

                    // 取得檔案 blob
                    const blob = await response.blob();

                    // 建立下載連結
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = `${title}.xlsx`;
                    document.body.appendChild(a);
                    a.click();

                    // 清理
                    window.URL.revokeObjectURL(url);
                    document.body.removeChild(a);

                    // 關閉載入提示
                    Swal.close();

                    // 顯示成功訊息
                    Swal.fire({
                        title: '下載成功！',
                        text: 'Excel 檔案已開始下載',
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false
                    });

                } catch (error) {
                    console.error('Excel 下載錯誤:', error);

                    // 關閉載入提示
                    Swal.close();

                    // 顯示錯誤訊息
                    Swal.fire({
                        title: '下載失敗',
                        text: error.message || '無法下載 Excel 檔案，請稍後再試',
                        icon: 'error',
                        confirmButtonText: '確定'
                    });
                }
            }
        },
        //刪除確認對話框
        deleteConfirm(url = null, options = {}) {
            const {
                title = '確定要刪除嗎？',
                text = '刪除後無法復原！',
                confirmButtonText = '確定刪除',
                cancelButtonText = '取消'
            } = options;

            Swal.fire({
                title: title,
                text: text,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: confirmButtonText,
                cancelButtonText: cancelButtonText,
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    this.performDelete(url);
                }
            });
        },
        // 執行刪除動作
        async performDelete(url = null) {
            try {
                // 顯示載入中
                Swal.fire({
                    title: '刪除中...',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                const response = await fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    }
                });

                if (!response.ok) {
                    throw new Error(`HTTP 錯誤！狀態：${response.status}`);
                }

                const result = await response.json();

                if (result.success) {
                    // 刷新表格
                    this.refreshTable();
                    Swal.fire({
                        title: '刪除成功！',
                        text: '選單已成功刪除',
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false
                    });
                    // 顯示成功訊息
                    //notyf.success('選單刪除成功！');
                } else {
                    throw new Error(result.message || '刪除失敗');
                }

            } catch (error) {
                console.error('刪除錯誤:', error);
                // 顯示錯誤訊息
                Swal.fire({
                    title: '刪除失敗',
                    text: error.message,
                    icon: 'error',
                    confirmButtonText: '確定'
                });
            }
        },

        //展開所有節點
        expandAll() {
            if (!this.table) return;
            this.table.blockRedraw();
            this.table.getRows().forEach(row => {
                try {
                    row.treeExpand();
                } catch (error) {
                    // 靜默忽略錯誤
                }
            });
            this.table.restoreRedraw();
        },

        //收合所有節點
        collapseAll() {
            if (!this.table) return;
            this.table.blockRedraw();
            this.table.getRows().forEach(row => {
                try {
                    row.treeCollapse();
                } catch (error) {
                    // 靜默忽略錯誤
                }
            });
            this.table.restoreRedraw();
        },

        //切換展開/收合
        toggleAll() {
            // 判斷動作並更新 checkbox
            if (this.$refs.expand.checked) {
                this.expandAll();
            } else {
                this.collapseAll();
            }
        },

        //放大表格
        zoomUp() {
            this.zoomLevel += 0.01;
            /* this.$refs.table.style.transform = `scale(${this.zoomLevel})`;
            this.$refs.table.style.transformOrigin = 'top center';
            this.$refs.table.style.height = `calc(100% / ${this.zoomLevel})`; */
            this.$refs.table.style.zoom = this.zoomLevel;
            localStorage.setItem('tableZoom_' + location.pathname, this.zoomLevel);
        },
        //縮小表格
        zoomDown() {
            this.zoomLevel -= 0.01;
            /* this.$refs.table.style.transform = `scale(${this.zoomLevel})`;
            this.$refs.table.style.transformOrigin = 'top center';
            this.$refs.table.style.height = `calc(100% / ${this.zoomLevel})`; */
            this.$refs.table.style.zoom = this.zoomLevel;
            localStorage.setItem('tableZoom_' + location.pathname, this.zoomLevel);
        },

        //重置縮放
        zoomReset() {
            this.zoomLevel = 1;
            this.$refs.table.style.zoom = this.zoomLevel;
            localStorage.setItem('tableZoom_' + location.pathname, this.zoomLevel);
        },

        //讀取本地 localStorage
        mounted() {
            const key = 'tableZoom_' + location.pathname;
            const zoom = localStorage.getItem(key);
            if (zoom) {
                this.zoomLevel = parseFloat(zoom);
                this.$refs.table.style.zoom = this.zoomLevel;
            }
        },
        createCheckboxFilter(cell, options) {
            let container = document.createElement("div");
            container.style.position = "relative";

            let input = document.createElement("input");
            input.className = "checkbox-dropdown-input";
            input.type = "text";
            input.readOnly = true;
            container.appendChild(input);

            // 下拉 list
            let list = document.createElement("div");
            list.className = "checkbox-dropdown-list";
            list.style.display = "none";

            let selectedValues = [];
            options.forEach(opt => {
                let label = document.createElement("label");
                label.style.display = "block";
                label.style.cursor = "pointer";

                let cb = document.createElement("input");
                cb.type = "checkbox";
                cb.value = opt;
                cb.classList.add("-checkbox");

                cb.addEventListener("change", () => {
                    selectedValues = Array.from(list.querySelectorAll("input:checked")).map(c => c.value);
                    input.value = selectedValues.join(", ");
                });

                label.appendChild(cb);
                label.appendChild(document.createTextNode(" " + opt));
                list.appendChild(label);
            });

            document.body.appendChild(list);

            // 展開/收合
            input.addEventListener("click", e => {
                document.querySelectorAll('.checkbox-dropdown-list').forEach(el => {
                    el.style.display = "none";
                });
                let rect = input.getBoundingClientRect();
                list.style.top = rect.bottom + window.scrollY + "px";
                list.style.left = rect.left + window.scrollX + "px";
                list.style.minWidth = rect.width + "px";
                list.style.display = "block";
                e.stopPropagation();
            });

            list.addEventListener("click", e => e.stopPropagation());
            //document.addEventListener("click", ()=>{ list.style.display="none"; });
            document.addEventListener("click", () => {
                if (list.style.display === "block") {
                    list.style.display = "none";
                    cell.getColumn().setHeaderFilterValue(selectedValues);
                }
            });
            return container;
        },
        headerFilterArrayFunc(values, rowValue) {
            if (!values || values.length === 0) return true;
            return values.includes(rowValue);
        },


        //勾選框相關
        updateCheckboxState(row, isSelected) {
            const rowData = row.getData();
            // 可以自定義條件，預設使用 checkboxCondition
            if (this.checkboxCondition ? this.checkboxCondition(rowData) : true) {
                const checkbox = row.getElement().querySelector('.row-checkbox');
                if (checkbox) {
                    checkbox.checked = isSelected;
                }
            }
        },
        bindCheckboxEvents() {
            // 使用事件委派處理所有 checkbox 點擊
            const tableElement = this.table.element;

            tableElement.addEventListener('click', (e) => {
                if (e.target.classList.contains('row-checkbox')) {
                    e.stopPropagation(); // 防止觸發 cellClick

                    // 找到對應的行
                    const rowElement = e.target.closest('.tabulator-row');
                    if (rowElement) {
                        const row = this.table.getRows().find(r => r.getElement() === rowElement);
                        if (row) {
                            const data = row.getData();
                            // 使用自定義條件檢查
                            if (this.checkboxCondition ? this.checkboxCondition(data) : true) {
                                // 根據 checkbox 狀態選取/取消選取行
                                if (e.target.checked) {
                                    row.select();
                                } else {
                                    row.deselect();
                                }
                            }
                        }
                    }
                }
            });
        },
        createCheckboxColumn(options = {}) {
            const {
                width = 50,
                condition = null, // 自定義條件函數
                showForAll = false, // 是否為所有行顯示 checkbox（但可能禁用）
                frozen = false,
            } = options;

            return {
                hozAlign: "center",
                headerSort: false,
                width: width,
                frozen: frozen,
                formatter: (cell) => {
                    const data = cell.getData();
                    const isSelectable = condition ? condition(data) : true;
                    const isSelected = cell.getRow().isSelected();

                    if (showForAll || isSelectable) {
                        return `
                            <label class="checkbox-wrapper flex-wrap ${!isSelectable ? 'opacity-50' : ''}">
                                <input type="checkbox" class="row-checkbox"
                                    ${isSelected ? "checked" : ""}
                                    ${!isSelectable ? "disabled" : ""} />
                            </label>
                        `;
                    }
                    return "";
                },
                cellClick: (e, cell) => {
                    if (e.target.classList.contains('row-checkbox')) {
                        return;
                    }
                    const data = cell.getData();
                    const isSelectable = condition ? condition(data) : true;
                    if (isSelectable) {
                        cell.getRow().toggleSelect();
                    }
                }
            };
        },
        initCheckboxFeature(condition = null) {
            this.checkboxCondition = condition;

            this.$nextTick(() => {
                if (this.table) {
                    // 監聽行選取/取消選取事件
                    this.table.on("rowSelected", (row) => {
                        this.updateCheckboxState(row, true);
                    });

                    this.table.on("rowDeselected", (row) => {
                        this.updateCheckboxState(row, false);
                    });

                    // 監聽資料載入完成事件，確保 checkbox 狀態正確
                    this.table.on("dataLoaded", () => {
                        this.table.getRows().forEach(row => {
                            this.updateCheckboxState(row, row.isSelected());
                        });
                        this.bindCheckboxEvents();
                    });
                }
            });
        },
        //顯示頁面說明Modal（可傳入單張或多張圖片）
        showManual(images = []) {
            if (!Array.isArray(images)) {
                images = [images];
            }
            const imageParam = images.join(',');
            GlobalModal.load(`/manual/${imageParam}`, { width: '80dvw' });
        },
    };
}
