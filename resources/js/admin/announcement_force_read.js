window.app = function () {
    return {
        // PDF 相關狀態
        pdfDocs: {},
        
        // 追蹤 PDF 載入狀態
        totalPdfs: 0,
        loadedPdfs: 0,
        
        // 是否可以標記已讀
        canMarkAsRead: false,
        
        // 提交中狀態
        isSubmitting: false,

        // 倒數計時器
        countdown: 3,
        isCountingDown: true,

        init() {
            console.log(this.canMarkAsRead?'Y':'N');

            // 先計算有多少個 PDF 需要載入
            const canvases = document.querySelectorAll('canvas[id^="pdf-canvas-"]');
            this.totalPdfs = canvases.length;            
            
            // 開始倒數計時
            this.startCountdown();
            
            // 初始化所有 PDF Canvas
            this.$nextTick(() => {
                this.initPdfViewers();
            });
        },
        // 開始倒數計時
        startCountdown() {
            const timer = setInterval(() => {
                this.countdown--;
                
                if (this.countdown <= 0) {
                    clearInterval(timer);
                    this.isCountingDown = false;
                    // ✅ 倒數結束後才開始檢查捲動
                    this.$nextTick(() => {
                        this.checkScrollPosition();
                    });
                }
            }, 1000);
        },
        // 處理捲軸點擊 - 防止拖曳
        handleScrollbarClick(event) {
            const container = this.$refs.scrollContainer;
            if (!container) return;
            
            // 檢查是否點擊在捲軸上 (點擊位置在容器可見寬度之外)
            const clickX = event.clientX;
            const containerRect = container.getBoundingClientRect();
            const isScrollbarClick = clickX > containerRect.right - 20; // 捲軸寬度約 15-20px
            
            // 如果點擊在捲軸上,阻止預設行為(拖曳)
            if (isScrollbarClick) {
                event.preventDefault();
                notyf.warning('請使用滾輪或鍵盤慢慢閱讀');
                return false;
            }
        },
        // 檢查捲動位置
        checkScrollPosition() {
            const container = this.$refs.scrollContainer;
            if (!container) return;
            
            // ✅ 倒數中不檢查
            if (this.isCountingDown) {
                this.canMarkAsRead = false;
                return;
            }
            
            // 如果還有 PDF 未載入完成,禁用按鈕
            if (this.totalPdfs > 0 && this.loadedPdfs < this.totalPdfs) {
                this.canMarkAsRead = false;
                console.log(this.canMarkAsRead?'Y':'N');
                return;
            }
            
            // 捲動容器的高度
            const scrollHeight = container.scrollHeight;
            // 可見區域高度
            const clientHeight = container.clientHeight;
            // 當前捲動位置
            const scrollTop = container.scrollTop;
            
            // 如果內容不需要捲動(內容較少),直接啟用按鈕
            if (scrollHeight <= clientHeight) {
                this.canMarkAsRead = true;
                console.log(this.canMarkAsRead?'Y':'N');
                return;
            }
            
            // ✅ 容許 10px 誤差,避免像素問題
            const isAtBottom = scrollHeight - scrollTop - clientHeight < 10;
            this.canMarkAsRead = isAtBottom;
            console.log(this.canMarkAsRead?'Y':'N');
        },
        
        // 初始化 PDF 檢視器 (渲染所有頁面)
        async initPdfViewers() {
            const containers = document.querySelectorAll('[data-pdf-container]');
            
            // 如果沒有 PDF,直接檢查捲動狀態
            if (containers.length === 0) {
                /* this.$nextTick(() => {
                    this.checkScrollPosition();
                }); */

                const checkWhenReady = () => {
                    if (!this.isCountingDown) {
                        this.checkScrollPosition();
                    } else {
                        setTimeout(checkWhenReady, 100);
                    }
                };
                this.$nextTick(checkWhenReady);
                return;
            }
            
            for (const container of containers) {
                const index = container.dataset.pdfIndex;
                const url = container.dataset.pdfUrl;
                
                if (!url) continue;
                
                try {
                    const loadingTask = window.pdfjsLib.getDocument(url);
                    const pdf = await loadingTask.promise;
                    
                    this.pdfDocs[index] = pdf;
                    
                    // ✅ 渲染所有頁面
                    await this.renderAllPages(container, pdf, index);
                    
                    // ✅ 標記此 PDF 已載入完成
                    this.loadedPdfs++;
                    
                    // PDF 渲染完成後重新檢查捲動
                    this.$nextTick(() => {
                        if (!this.isCountingDown) {
                            this.checkScrollPosition();
                        }
                    });
                    /* this.$nextTick(() => {
                        this.checkScrollPosition();
                    }); */
                } catch (error) {
                    console.error('PDF 載入失敗:', error);
                    container.innerHTML = '<div class="alert alert-error"><span>PDF 載入失敗</span></div>';
                    
                    // ✅ 即使載入失敗也要計數,避免卡住
                    this.loadedPdfs++;
                    this.$nextTick(() => {
                        if (!this.isCountingDown) {
                            this.checkScrollPosition();
                        }
                    });
                    /* this.$nextTick(() => {
                        this.checkScrollPosition();
                    }); */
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
        
        // 標記為已讀
        async markAsRead(announcementId) {
            // 雙重檢查
            if (!this.canMarkAsRead) {
                notyf.error('請先閱讀完整內容');
                return;
            }
            
            // 防止重複提交
            if (this.isSubmitting) {
                return;
            }
            
            // 設定提交中狀態
            this.isSubmitting = true;
            
            try {
                const response = await fetch(`/announcement/mark-read/${announcementId}`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                });
                
                const data = await response.json();
                
                if (data.success) {
                    // ✅ 成功後保持 loading 狀態直到跳轉
                    notyf.success('即將跳轉...');
                    setTimeout(() => {
                        window.location.href = data.redirect;
                    }, 200);
                } else {
                    // ✅ 失敗時恢復按鈕狀態
                    this.isSubmitting = false;
                    notyf.error(data.message || '操作失敗,請重試');
                }
            } catch (error) {
                console.error('Error:', error);
                notyf.error('操作失敗,請重試');
            }
        },
    }
}