window.GlobalModal = {

    // 儲存當前開啟的模態框
    openModals: [],

    // 載入內容到模態框
    load: function(url, options = {}) {
        const modal = this.create(options);
        const modalBox = modal.querySelector('.modal-box');
        const modalBackdrop = modal.querySelector('.modal-backdrop');
        const loadingElement = modalBackdrop.querySelector('.loading');

        // 延遲顯示 loading
        let showLoadingTimeout = setTimeout(() => {
            loadingElement.style.display = 'block';
        }, 200);

        if (!options.params) options.params = {};
        options.params.Gml = 1;
        // 載入內容

        if (options.params && Object.keys(options.params).length > 0) {
            const params = new URLSearchParams(options.params);
            url += (url.includes('?') ? '&' : '?') + params.toString();
        }
        /* if(options.params){
            const params = new URLSearchParams(options.params);
            url += '?' + params.toString()
        } */
        fetch(url)
            .then(response => response.text())
            .then(html => {
                // 取消顯示 loading（如果還沒顯示的話）
                clearTimeout(showLoadingTimeout);
                modalBox.insertAdjacentHTML('beforeend', html);
                modalBox.style.display = 'grid';
                loadingElement.style.display = 'none';
                this.executeScripts(modal);
                // 初始化表單元件
                this.initFormElements(modal);
            })
            .catch(error => {
                clearTimeout(showLoadingTimeout);
                modalBox.insertAdjacentHTML('beforeend', '<p class="text-red-500">載入失敗</p>');
                modalBox.style.display = 'grid';
                loadingElement.style.display = 'none';
            });
        return modal;
    },

    // 建立模態框
    create: function(options = {}) {

        // 生成隨機 ID
        const modalId = this.generateUniqueId();
        const modalZIndex = 1050 + (document.querySelectorAll('.modal:not([style*="display: none"])').length) * 10;

        // 預設允許點擊外面關閉
        const closeOnBackdrop = options.closeOnBackdrop !== false;

        // 建立新的模態框 HTML
        const modalHtml = `
            <div id="${modalId}" class="modal" role="dialog" style="z-index: ${modalZIndex}" open data-close-on-backdrop="${closeOnBackdrop}">
                <div class="modal-box watermark-bg max-w-[100vw] " style="width: ${options.width || '400px'};display:none;">
                    <button type="button" class="btn btn-sm btn-circle btn-ghost absolute right-2 top-2 z-10" onclick="GlobalModal.destroyById('${modalId}')">✕</button>
                </div>
                <div class="modal-backdrop" onclick="GlobalModal.handleBackdropClick('${modalId}')">
                    <div class="loading loading-spinner loading-lg"></div>
                </div>
            </div>
        `;

        // 插入到頁面
        document.body.insertAdjacentHTML('beforeend', modalHtml);

        const modal = document.getElementById(modalId);

        // 加入到開啟的模態框列表
        this.openModals.push(modalId);

        // 如果是第一個模態框，綁定 ESC 鍵監聽器
        if (this.openModals.length === 1) {
            this.bindEscapeKey();
        }

        // 重新初始化浮水印（使用全域函數）
        if (typeof window.initWatermark === 'function') {
            window.initWatermark(modal);
        }

        modal.refreshModal = function(url, options = {}) {
            GlobalModal.refreshModal(modal.id, url, options);
        };

        return modal;
    },

    // 生成唯一 ID
    generateUniqueId: function() {
        return 'modal-' + Math.random().toString(36).slice(2, 11) + '-' + Date.now();
    },

    // 處理背景點擊事件
    handleBackdropClick: function(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            const closeOnBackdrop = modal.getAttribute('data-close-on-backdrop') === 'true';
            if (closeOnBackdrop) {
                this.destroyById(modalId);
            }
        }
    },

    // 預覽檔案
    preview: function (url, options = {}) {
        options.width = options.width || 'auto';
        const modal = this.create(options);
        const modalBox = modal.querySelector('.modal-box');
        const modalBackdrop = modal.querySelector('.modal-backdrop');
        const loadingElement = modalBackdrop.querySelector('.loading');
        // 顯示 loading
        loadingElement.style.display = 'block';

        // 判斷檔案副檔名
        const params = new URLSearchParams(url.split('?')[1]);
        const ext = (params.get('ext') || '').toLowerCase();
        //console.log(ext);return;

        let content = '';
        let widthClass = '';
        let heightClass = '';

        // 圖片
        if (['png','jpg','jpeg','gif','webp','bmp','jfif'].includes(ext)) {
            content = `<img src="${url}" class="max-w-full max-w-[80vw] mx-auto" />`;
            widthClass = 'w-full';
            heightClass = 'max-h-[90vh]';
        }
        // PDF
        else if (ext === 'pdf') {
            content = `<iframe src="${url}" class="w-full h-full" frameborder="0"></iframe>`;
            widthClass = 'w-[1200px]';
            heightClass = 'h-[90vh]';
        }
        // Word / Excel / PPT → Office Viewer
        else if (['doc','docx','xls','xlsx','ppt','pptx'].includes(ext)) {
            const officeViewerUrl = "https://view.officeapps.live.com/op/embed.aspx?src=" + encodeURIComponent(url);
            content = `<iframe src="${officeViewerUrl}" class="w-full h-full" frameborder="0"></iframe>`;
            widthClass = 'w-[1200px]';
            heightClass = 'h-[90vh]';
        }
        // 其他檔案 → 下載
        else {
            window.open(url, '_blank'); // 直接觸發下載
            modal.destroyById(modal.id); // 關閉 modal
            return;
        }

        // 插入內容
        setTimeout(() => {
            const wrappedContent = `<div class="overflow-auto ${widthClass} ${heightClass}">${content}</div>`;
            modalBox.insertAdjacentHTML('beforeend', wrappedContent);
            modalBox.style.display = 'grid';
            loadingElement.style.display = 'none';
        }, 0);
    },

    // 初始化表單元件
    initFormElements: function(container) {
        // 初始化所有 TomSelect
        container.querySelectorAll('.tomselect').forEach(select => {
            const plugins = [];
            if (select.hasAttribute('multiple')) {
                plugins.push('remove_button');
            }
            plugins.push('change_listener');
            const tomSelect = new TomSelect(select, {
                dropdownParent: 'body',
                plugins: plugins,
                maxOptions: null,
            });
            select.tomSelectInstance = tomSelect;
        });
    },

    close(me){
        const modal = me.closest('[id^="modal-"]');
        if (modal) {
            this.destroyById(modal.id);
        }
    },

    // 銷毀表單元件
    destroyFormElements: function(container) {
        container.querySelectorAll('.tomselect').forEach(select => {
            if (select.tomSelectInstance) {
                select.tomSelectInstance.destroy();
                delete select.tomSelectInstance;
            }
        });
    },

    // 根據 ID 銷毀特定模態框
    destroyById: function(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            this.destroyFormElements(modal);
            modal.remove();

            // 從開啟的模態框列表中移除
            this.openModals = this.openModals.filter(id => id !== modalId);

            // 如果沒有模態框了，移除 ESC 鍵監聽器
            if (this.openModals.length === 0) {
                this.unbindEscapeKey();
            }
        }
    },

    // 綁定 ESC 鍵事件
    bindEscapeKey: function() {
        this.escapeHandler = (event) => {
            if (event.key === 'Escape' && this.openModals.length > 0) {
                // 關閉最上層（最後開啟）的模態框
                const topModalId = this.openModals[this.openModals.length - 1];
                this.destroyById(topModalId);
            }
        };
        document.addEventListener('keydown', this.escapeHandler);
    },

    // 移除 ESC 鍵事件
    unbindEscapeKey: function() {
        if (this.escapeHandler) {
            document.removeEventListener('keydown', this.escapeHandler);
            this.escapeHandler = null;
        }
    },

    // 執行scripts
    executeScripts: function(container) {
        const scripts = container.querySelectorAll('script');

        if (scripts.length === 0) {
            // 如果沒有腳本，直接初始化 Alpine
            this.initializeAlpine(container);
            return;
        }

        let loadedScripts = 0;
        const totalScripts = scripts.length;

        scripts.forEach((script, index) => {
            if (script.src) {
                //console.log(`外部腳本 ${index + 1}:`, script.src);
                this.loadExternalScript(script.src, () => {
                    loadedScripts++;
                    if (loadedScripts === totalScripts) {
                        this.initializeAlpine(container);
                    }
                });
            } else {
                //console.log(`內聯腳本 ${index + 1}:`, script.textContent.substring(0, 50) + '...');
                this.executeInlineScript(script.textContent, index, () => {
                    loadedScripts++;
                    if (loadedScripts === totalScripts) {
                        this.initializeAlpine(container);
                    }
                });
            }
        });
    },

    // 新增：獨立的 Alpine 初始化方法
    initializeAlpine: function(container) {
        if (window.Alpine && Alpine.initTree) {
            // 延遲一下確保所有腳本都執行完畢
            setTimeout(() => {
                Alpine.initTree(container);
                //console.log('Alpine 初始化完成');
            }, 50);
        }
    },

    // 載入外部腳本 - 增加回調支援
    loadExternalScript: function(src, callback = null) {
        const existingScript = document.querySelector(`script[src="${src}"]`);
        if (existingScript) {
            //console.log('外部腳本已存在，跳過:', src);
            if (callback) callback();
            return;
        }

        const newScript = document.createElement('script');
        newScript.src = src;
        newScript.async = false;
        newScript.onload = () => {
            //console.log('外部腳本載入成功:', src);
            if (callback) callback();
        };
        newScript.onerror = () => {
            //console.error('外部腳本載入失敗:', src);
            if (callback) callback(); // 即使失敗也要執行回調
        };
        document.head.appendChild(newScript);
    },

    // 執行內聯腳本 - 改進錯誤處理和 Blade 語法檢測
    executeInlineScript: function(content, index = 0, callback = null) {
        const scriptContent = content.trim();
        if (!scriptContent) {
            //console.log('空的腳本內容，跳過執行');
            if (callback) callback();
            return;
        }

        try {
            // 檢查是否包含 Blade 語法但已經被處理過
            const hasProcessedBladeContent = scriptContent.includes('window.') &&
                                        (scriptContent.includes('[') || scriptContent.includes('{'));

            // 檢查是否包含未處理的 Blade 語法
            const unprocessedBladePatterns = [
                /@json\s*\(\s*\$[^)]*\s*\)\s*$/, // 單純的 @json($var) 語法
                /\{\{\s*\$[^}]+\}\}/, // {{ $var }} 語法
                /@[a-zA-Z]+\s*\([^)]*\$[^)]*\)/, // 其他 Blade 指令
            ];

            const hasUnprocessedBlade = unprocessedBladePatterns.some(pattern => pattern.test(scriptContent));

            if (hasUnprocessedBlade) {
                //console.warn('腳本包含未處理的 Blade 語法，跳過執行:', scriptContent.substring(0, 100) + '...');
                if (callback) callback();
                return;
            }

            // 立即執行而不是延遲執行（特別是對於資料設定）
            if (scriptContent.includes('window.') || hasProcessedBladeContent) {
                // 這些是資料設定腳本，需要立即執行
                const scriptFunction = new Function(scriptContent);
                scriptFunction();
                //console.log(`資料設定腳本 ${index + 1} 立即執行完成`);
                if (callback) callback();
                return;
            }

            // 其他腳本延遲執行
            const scriptFunction = new Function(`
                "use strict";
                try {
                    ${scriptContent}
                    return { success: true };
                } catch (error) {
                    return { success: false, error: error };
                }
            `);

            // 短延遲執行
            setTimeout(() => {
                try {
                    const result = scriptFunction();
                    if (result.success) {
                        //console.log(`內聯腳本 ${index + 1} 執行成功`);
                    } else {
                        //console.error(`內聯腳本 ${index + 1} 執行失敗:`, result.error);
                    }
                } catch (error) {
                    //console.error(`內聯腳本 ${index + 1} 執行失敗:`, error);
                } finally {
                    if (callback) callback();
                }
            }, 50); // 減少延遲時間

        } catch (error) {
            //console.error(`腳本 ${index + 1} 解析錯誤:`, error);
            //console.error('錯誤的腳本內容:', scriptContent);
            if (callback) callback();
        }
    },
    refreshModal: function(modalId, url, options = {}) {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        const modalBox = modal.querySelector('.modal-box');
        const modalBackdrop = modal.querySelector('.modal-backdrop');
        const loadingElement = modalBackdrop.querySelector('.loading');

        // 1. 加一層 mask
        let mask = modalBox.querySelector('.modal-refresh-mask');
        if (!mask) {
            mask = document.createElement('div');
            mask.className = 'modal-refresh-mask';
            mask.style.position = 'absolute';
            mask.style.top = '0';
            mask.style.left = '0';
            mask.style.width = '100%';
            mask.style.height = '100%';
            mask.style.background = 'rgba(0,0,0,0.3)';
            mask.style.display = 'flex';
            mask.style.alignItems = 'center';
            mask.style.justifyContent = 'center';
            mask.style.zIndex = '100';
            mask.innerHTML = `<div class="loading loading-spinner loading-lg"></div>`;
            modalBox.appendChild(mask);
        } else {
            mask.style.display = 'flex';
        }

        // 2. fetch 新內容
        let fetchUrl = url;
        if(options.params){
            const params = new URLSearchParams(options.params);
            fetchUrl += '?' + params.toString();
        }
        fetch(fetchUrl)
            .then(response => response.text())
            .then(html => {
                // 3. 清空內容、插入新內容
                modalBox.innerHTML = `
                    <button type="button" class="btn btn-sm btn-circle btn-ghost absolute right-2 top-2 z-10" onclick="GlobalModal.destroyById('${modalId}')">✕</button>
                `;
                modalBox.insertAdjacentHTML('beforeend', html);

                // 4. 移除 mask
                // 重新加回 mask（避免被 innerHTML 清掉）
                mask = document.createElement('div');
                mask.className = 'modal-refresh-mask fixed inset-0 bg-black bg-opacity-30 flex items-center justify-center z-50';
                mask.style.display = 'none';
                modalBox.appendChild(mask);

                modalBox.style.display = 'grid';
                loadingElement.style.display = 'none';
                this.executeScripts(modal);
                this.initFormElements(modal);
            })
            .catch(error => {
                mask.style.display = 'none';
                modalBox.insertAdjacentHTML('beforeend', '<p class="text-red-500">載入失敗</p>');
                modalBox.style.display = 'grid';
                loadingElement.style.display = 'none';
            });
    },
};



window.swalFetch = function({ title, text, url, method = 'POST', body = null, callback = null, options = {} }) {
    Swal.fire({
        title,
        text,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: '確定',
        cancelButtonText: '取消',
        ...options,
    }).then((result) => {
        if (result.isConfirmed) {
            // 如果有 input，將輸入值加到 body.reason
            let sendBody = body ? { ...body } : {};
            if (options.input && result.value !== undefined) {
                sendBody.text = result.value;
            }
            fetch(url, {
                method,
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: Object.keys(sendBody).length ? JSON.stringify(sendBody) : null
                //body: body ? JSON.stringify(body) : null
            })
            .then(response => response.json())
            .then(data => {
                if (callback) callback(data);
            })
            .catch((error) => {
                //console.error('Error:', error);
            });
        }
    });
};
