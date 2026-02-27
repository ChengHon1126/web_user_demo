window.app = function () {
    return {
        themeMode: localStorage.getItem('themeMode') || 'masada',
        items: [],
        doneItems: [],
        tab: 'sign', // 新增 tab 狀態
        search: '',
        searchBoard: '',
        searchApproval: '',
        approvalStatusFilter: '',
        announcementTypesFilter: '',
        approvals: [],
        approvalFull: false,
        signDeptFilter: '',
        boards: [],
        notices: [],
        loading1: true,
        loading2: true,
        loading3: true,
        loading4: true,
        //loading5: true,
        showDept: localStorage.getItem('showDept') === 'true',
        showCheckbox: localStorage.getItem('showCheckbox') === 'true',
        selectedIds: [],
        //初始化
        init() {
            this.fetchBoardList();
            this.fetchNoticeList();
            this.fetchmApprovalList();
            this.fetchSignList();
            this.fetchDoneList();
            // 高亮選項
            this.$nextTick(() => {
                this.highlightCurrentMonthOptions();
            });
            // 分頁切回來偵測
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    this.onTabVisible();
                }
            });

            if (this.themeMode === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
            } else {
                document.documentElement.setAttribute('data-theme', 'masada');
            }

            // 待處理連結點擊設 flag
            setTimeout(() => {
                document.querySelectorAll('[data-sign-link]').forEach(el => {
                    el.addEventListener('click', () => {
                        localStorage.setItem('fromSignLink', '1');
                    });
                });
            }, 500);
        },
        updateStar(item) {
            // 星星狀態循環：0(空白)→1(黃)→2(橘)→3(紅)→0
            item.star = (item.star + 1) % 3;
            // 呼叫API更新後端
            fetch('/dashboard/star', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    id: item.fd_id,
                    type: item.type,
                    star: item.star,
                })
            });
        },
        changeMode() {
            if (this.themeMode === 'masada') {
                this.themeMode = 'dark';
                //document.documentElement.classList.add('dark');
                document.documentElement.setAttribute('data-theme', 'dark');
                localStorage.setItem('themeMode', 'dark');
            } else {
                this.themeMode = 'masada';
                //document.documentElement.classList.remove('dark');
                document.documentElement.setAttribute('data-theme', 'masada');
                localStorage.setItem('themeMode', 'masada');
            }
        },
        toggleDept() {
            this.showDept = !this.showDept;
            localStorage.setItem('showDept', this.showDept);
        },
        toggleCheckbox() {
            this.showCheckbox = !this.showCheckbox;
            localStorage.setItem('showCheckbox', this.showCheckbox);
        },
        batchPrint() {
            if (this.selectedIds.length === 0) {
                alert('請先選擇要列印的項目');
                return;
            }
            const url = `/printBatch?uuids=${this.selectedIds.join(',')}`;
            window.open(url, '_blank');            
            // 列印後清空選取
            this.selectedIds = [];
        },
        // 取得部門群組清單
        getDeptGroups() {
            const select = this.$refs.signDeptSelect;
            const groups = {};
            if (select) {
                Array.from(select.options).forEach(opt => {
                    if (opt.value && opt.value !== 'other' && opt.value !== '') {
                        groups[opt.value] = opt.value;
                    }
                });
            }
            return groups;
        },
        // 高亮今天在區間內的選項
        highlightCurrentMonthOptions() {
            const select = this.$refs.signDeptSelect;
            if (!select) return;

            const today = new Date();
            const todayStr = today.toISOString().split('T')[0]; // YYYY-MM-DD 格式

            Array.from(select.options).forEach(opt => {
                const start = opt.dataset.start;
                const end = opt.dataset.end;
                // 排除永久有效的選項(結束日為 2099-12-31 或全部)
                if (end === '2099-12-31' || !end) return;
                // 檢查今天是否在區間內
                if (start && end && todayStr >= start && todayStr <= end) {
                    opt.style.fontWeight = 'bold';
                    opt.style.color = '#2563eb'; // Tailwind blue-600
                }
            });
        },
        // 共同的部門過濾
        matchDept(item) {
            if (!this.signDeptFilter) return true;
            const deptName = (item.dept_name || '').trim();
            if (!deptName) return this.signDeptFilter === 'other';

            const deptGroups = this.getDeptGroups();
            const allDepts = Object.values(deptGroups).join('+').split('+').map(d => d.trim());

            if (this.signDeptFilter === 'other') {
                // 不屬於任何已定義部門群組的視為孤兒
                return !allDepts.some(dept => deptName.includes(dept));
            }
            const selected = this.signDeptFilter.split('+').map(d => d.trim());
            return selected.some(dept => deptName.includes(dept));
        },

        // 共同的關鍵字過濾
        matchSearch(item, keyword) {
            if (!keyword) return true;
            const q = keyword.toLowerCase();
            return (
                (item.doc_subject && item.doc_subject.toLowerCase().includes(q)) ||
                (item.name && item.name.toLowerCase().includes(q)) ||
                (item.cate && item.cate.toLowerCase().includes(q)) ||
                (item.dept_name && item.dept_name.toLowerCase().includes(q)) ||
                (item.account_id && item.account_id.toLowerCase().includes(q))
            );
        },
        //篩選待處理跟已處理
        get filteredItems() {
            const keyword = this.search.trim().toLowerCase();

            // 待處理：只篩選部門和關鍵字，不限制日期
            const signFiltered = (this.items || [])
                .filter(i => this.matchDept(i))
                .filter(i => this.matchSearch(i, keyword));

            // 已處理：篩選部門、關鍵字、日期區間
            let doneFiltered = (this.doneItems || [])
                .filter(i => this.matchDept(i))
                .filter(i => this.matchSearch(i, keyword));

            // 如果選擇了特定部門，套用日期區間篩選
            if (this.signDeptFilter) {
                const range = this.dateRange;
                doneFiltered = doneFiltered.filter(item => {
                    const itemDate = this.parseItemDate(item.sort_time);
                    if (!itemDate) return false;
                    return itemDate >= range.start && itemDate <= range.end;
                });
            }

            // 更新 badge 數字
            if (this.$refs?.signBadge) this.$refs.signBadge.textContent = signFiltered.length;
            if (this.$refs?.doneBadge) this.$refs.doneBadge.textContent = doneFiltered.length;

            // 緩存供完成率使用
            this._signCount = signFiltered.length;
            this._doneCount = doneFiltered.length;

            // 回傳目前分頁的顯示清單
            return this.tab === 'sign' ? signFiltered : doneFiltered;
        },
        // 格式化月份區間為 MM/DD-MM/DD
        formatMonthRange(start, end) {
            const formatDate = (dateStr) => {
                const [y, m, d] = dateStr.split('-');
                return `${m}/${d}`;
            };
            return `${formatDate(start)}-${formatDate(end)}`;
        },

        // 日期區間（用於已處理清單篩選）
        get dateRange() {
            const opt = this.$refs?.signDeptSelect?.selectedOptions?.[0];
            const start = opt?.dataset?.start;
            const end = opt?.dataset?.end;

            // 如果有設定區間就使用
            if (start && end) {
                return { start, end };
            }

            // 無設定時預設本月
            return {
                start: this.currentMonthStart,
                end: this.currentMonthEnd
            };
        },
        // 本月起始日
        get currentMonthStart() {
            const now = new Date();
            const year = now.getFullYear();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            return `${year}-${month}-01`;
        },

        // 本月結束日
        get currentMonthEnd() {
            const now = new Date();
            const year = now.getFullYear();
            const month = now.getMonth();
            const lastDay = new Date(year, month + 1, 0).getDate();
            const monthStr = String(month + 1).padStart(2, '0');
            return `${year}-${monthStr}-${lastDay}`;
        },
        // 日期區間提示文字（僅顯示 MM/DD-MM/DD）
        get dateRangeHint() {
            // 檢查是否有選擇部門過濾
            if (!this.signDeptFilter) {
                return '';
            }

            const opt = this.$refs?.signDeptSelect?.selectedOptions?.[0];
            if (!opt?.dataset?.start || !opt?.dataset?.end) {
                return '';
            }

            const start = opt.dataset.start;
            const end = opt.dataset.end;

            // 格式化為 MM/DD
            const formatDate = (dateStr) => {
                const [y, m, d] = dateStr.split('-');
                return `${m}/${d}`;
            };

            return (end==='2099-12-31')?'顯示區間:全部':`顯示區間:${formatDate(start)}-${formatDate(end)}`;
        },
        // 解析日期字串為 YYYY-MM-DD 格式
        parseItemDate(dateStr) {
            if (!dateStr) return null;

            const raw = dateStr.trim();

            // 標準格式：YYYY-MM-DD
            if (/^\d{4}-\d{2}-\d{2}/.test(raw)) {
                return raw.slice(0, 10);
            }

            // YYYY/MM/DD 格式
            if (/^\d{4}\/\d{2}\/\d{2}/.test(raw)) {
                const parts = raw.slice(0, 10).split('/');
                return `${parts[0]}-${parts[1]}-${parts[2]}`;
            }

            // MM/DD 格式（假設為當年）
            const mmdd = raw.match(/^(\d{2})\/(\d{2})/);
            if (mmdd) {
                const now = new Date();
                const year = now.getFullYear();
                return `${year}-${mmdd[1]}-${mmdd[2]}`;
            }

            return null;
        },
        // 是否符合日期區間(僅用於已完成清單)
        matchMonth(item) {
            const raw = (item.sort_time || '').trim();
            if (!raw) return false;

            const range = this.dateRange;
            let itemDate = null;

            // 處理標準格式：YYYY-MM-DD
            if (/^\d{4}-\d{2}-\d{2}/.test(raw)) {
                itemDate = raw.slice(0, 10);
            }
            // 處理 YYYY/MM/DD
            else if (/^\d{4}\/\d{2}\/\d{2}/.test(raw)) {
                const parts = raw.slice(0, 10).split('/');
                itemDate = `${parts[0]}-${parts[1]}-${parts[2]}`;
            }
            // 處理 MM/DD 格式
            else {
                const mmdd = raw.match(/^(\d{2})\/(\d{2})/);
                if (mmdd) {
                    const now = new Date();
                    const year = now.getFullYear();
                    itemDate = `${year}-${mmdd[1]}-${mmdd[2]}`;
                }
            }

            // 無法解析日期
            if (!itemDate) return false;

            // 判斷是否在區間內
            return itemDate >= range.start && itemDate <= range.end;
        },

        // 完成率計算（使用篩選後的數字）
        get completionRate() {
            const sign = Number(this._signCount || 0);
            const done = Number(this._doneCount || 0);
            //防呆，如果分子分母都0計算為100%
            if (sign === 0 && done === 0) return 100;
            const total = sign + done;
            return total > 0 ? Math.round(done / total * 100) : 100;
        },

        //篩選我發起的簽核
        get filteredApprovals() {
            const keyword = this.searchApproval.trim().toLowerCase();
            const status = this.approvalStatusFilter;
            let list = this.approvals;
            if (status) {
                list = list.filter(item => item.status_name === status);
            }
            if (!keyword) return list;
            return list.filter(item =>
                (item.subject && item.subject.toLowerCase().includes(keyword))||
                (item.now_step_name && item.now_step_name.toLowerCase().includes(keyword))
            );
        },
        //篩選公告欄
        get filteredBoards() {
            const keyword = this.searchBoard.trim().toLowerCase();
            const type = this.announcementTypesFilter;
            let list = this.boards;
            if (type) {
                list = list.filter(item => item.type_id == type);
            }
            if (!keyword) return list;
            return list.filter(item =>
                (item.title && item.title.toLowerCase().includes(keyword))
            );
        },
        onTabVisible() {
            if (localStorage.getItem('fromSignLink')) {
                // 這裡放你要做的事，例如重新載入待處理
                this.fetchSignList(false);
                localStorage.removeItem('fromSignLink');
            }
        },
        async fetchSignList($loading = true) {
            this.loading1 = $loading;
            try {
                const res = await fetch('/dashboard/sign');
                const data = await res.json();
                this.items = data;
                this.$refs.signBadge.textContent = this.items.length;
                setTimeout(() => {
                    document.querySelectorAll('[data-sign-link]').forEach(el => {
                        el.addEventListener('click', () => {
                            localStorage.setItem('fromSignLink', '1');
                        });
                    });
                }, 100);
            } catch (e) {
                console.error(e);
            } finally {
                this.loading1 = false;
            }
        },
        async fetchDoneList() {
            //this.loading5 = true;
            try {
                const res = await fetch('/dashboard/done');
                const data = await res.json();
                this.doneItems = data;
                this.$refs.doneBadge.textContent = this.doneItems.length;
            } catch (e) {
                console.error(e);
            } finally {
                //this.loading5 = false;
            }
        },
        async fetchmApprovalList() {
            this.loading2 = true;
            try {
                const res = await fetch('/dashboard/approval');
                const data = await res.json();
                this.approvals = data;
                this.$refs.approvalBadge.textContent = this.approvals.length;
            } catch (e) {
                console.error(e);
            } finally {
                this.loading2 = false;
            }
        },
        async fetchNoticeList() {
            this.loading4 = true;
            try {
                const res = await fetch('/dashboard/notice');
                const data = await res.json();
                this.notices = data;
            } catch (e) {
                console.error(e);
            } finally {
                this.loading4 = false;
            }
        },
        async fetchBoardList() {
            this.loading3 = true;
            try {
                const res = await fetch('/admin/announcement/list');
                const data = await res.json();
                this.boards = data;
            } catch (e) {
                console.error(e);
            } finally {
                this.loading3 = false;
            }
        },
        openAnnouncement(id) {
            GlobalModal.load(`/admin/announcement/detail/${id}`, {
                width: '1000px',
            });
        },
        //移除通知
        removeNotice(idx) {
            const notice = this.notices[idx];
            fetch(`/dashboard/notice/${notice.id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            }).then(() => {
                this.notices.splice(idx, 1);
            }).catch(e => {
                console.error(e);
            });
        },
    }
}

window.detail = function () {
    return {
        // PDF 相關狀態
        pdfDocs: {},
        
        // 追蹤 PDF 載入狀態
        totalPdfs: 0,
        loadedPdfs: 0,
        init() {
            // 初始化 PDF 檢視器
            this.$nextTick(() => {
                this.initPdfViewers();
            });
        },
        // 初始化 PDF 檢視器 (渲染所有頁面)
        async initPdfViewers() {
            const containers = document.querySelectorAll('[data-pdf-container]');
            
            for (const container of containers) {
                dd('初始化 PDF 檢視器:', container);
                const index = container.dataset.pdfIndex;
                const url = container.dataset.pdfUrl;
                
                if (!url) continue;
                
                try {
                    const loadingTask = window.pdfjsLib.getDocument(url);
                    const pdf = await loadingTask.promise;
                    
                    this.pdfDocs[index] = pdf;
                    
                    // ✅ 渲染所有頁面
                    await this.renderAllPages(container, pdf, index);
                    
                } catch (error) {
                    console.error('PDF 載入失敗:', error);
                    container.innerHTML = '<div class="alert alert-error"><span>PDF 載入失敗</span></div>';
                }
            }
        },
        
        // ✅ 渲染所有頁面
        async renderAllPages(container, pdfDoc, index) {
            const totalPages = pdfDoc.numPages;
            
            // 更新頁數資訊
            const pageInfoEl = container.querySelector('.pdf-page-info');
            if (pageInfoEl) {
                pageInfoEl.textContent = `共 ${totalPages} 頁`;
            }
            
            // 取得 canvas 容器
            const canvasContainer = container.querySelector('.pdf-canvas-container');
            if (!canvasContainer) return;
            
            // 清空容器
            canvasContainer.innerHTML = '';
            
            // 取得容器寬度
            const containerWidth = canvasContainer.clientWidth;
            
            // 逐頁渲染
            for (let pageNum = 1; pageNum <= totalPages; pageNum++) {
                const page = await pdfDoc.getPage(pageNum);
                
                // 計算適當的縮放比例
                const viewport = page.getViewport({ scale: 1.0 });
                const scale = (containerWidth - 32) / viewport.width; // 32px padding
                const scaledViewport = page.getViewport({ scale });
                
                // 建立 canvas 元素
                const canvas = document.createElement('canvas');
                canvas.className = 'mx-auto w-full';//mb-4 shadow-lg
                canvas.height = scaledViewport.height;
                canvas.width = scaledViewport.width;
                
                const context = canvas.getContext('2d');
                
                const renderContext = {
                    canvasContext: context,
                    viewport: scaledViewport
                };
                
                await page.render(renderContext).promise;
                
                // 加入頁碼標籤
                const pageLabel = document.createElement('div');
                //pageLabel.className = 'text-center text-sm text-base-content/60 mb-2';
                //pageLabel.textContent = `第 ${pageNum} 頁`;
                
                canvasContainer.appendChild(pageLabel);
                canvasContainer.appendChild(canvas);
            }
        },
    
    }
}