//共用模組 (請勿自行更改)

export function initMixin() {
    return {
        initSelect(options = {}, selector = 'select.tomselect') {
            function fixDropdownPosition(ts, dropdown) {
                const rect = ts.control.getBoundingClientRect();
                const dropdownHeight = dropdown.offsetHeight;
                const viewportHeight = window.innerHeight;

                const spaceBelow = viewportHeight - rect.bottom;
                const spaceAbove = rect.top;

                if (spaceBelow < dropdownHeight && spaceAbove > dropdownHeight) {
                    // 往上
                    dropdown.style.top = (rect.top - dropdownHeight) + 'px';
                    dropdown.style.left = rect.left + 'px';
                } else {
                    // 往下 (預設)
                    dropdown.style.top = rect.bottom + 'px';
                    dropdown.style.left = rect.left + 'px';
                }
            }

            this.$root.querySelectorAll(`${selector}:not(.tomselected)`).forEach(select => {
                const plugins = [];
                if (select.hasAttribute('multiple')) {
                    plugins.push('remove_button');
                }else{
                    //plugins.push('dropdown_input');
                }
                const tomSelect = new TomSelect(select, {
                    dropdownParent: 'body',
                    plugins: plugins,
                    maxOptions: null,
                    render:{
                        no_results:function(data,escape){
                            return '<div class="no-results red">沒有找到 "'+escape(data.input)+'"</div>';
                        },
                    },
                    onItemAdd: function() {
                        fixDropdownPosition(this, this.dropdown);
                    },
                    onItemRemove: function() {
                        fixDropdownPosition(this, this.dropdown);
                    },
                    onDropdownOpen: function(dropdown) {
                        fixDropdownPosition(this, dropdown);
                    },
                    onDropdownClose: function() {
                        // 關掉時清掉 style，避免下次 bug
                        this.dropdown.style.top = '';
                        this.dropdown.style.bottom = '';
                    },
                    /* onChange(value) {
                        // 讓 Alpine 接收到更新
                        this.input.dispatchEvent(new Event("change"));
                    }, */
                    ...options,
                });
                select.tomSelectInstance = tomSelect;
                
                /* const xModel = select.getAttribute('x-model');
                if (xModel ) {


                } */
            });
        },
        // 同步 TomSelect 與 Alpine.js 的值 (改善Tomselect不會同步的問題)
        syncTomSelectWithAlpine(selectName, alpineObj, alpineKey) {
            let select = document.querySelector(`select[name="${selectName}"]`);
            if (select && select.tomselect) {
                // 靜默設值，不觸發 change
                select.tomselect.setValue(alpineObj[alpineKey] || '', true);
            }
            if (alpineObj.$watch) {
                alpineObj.$watch(alpineKey, value => {
                    let select = document.querySelector(`select[name="${selectName}"]`);
                    if (select && select.tomselect) {
                        select.tomselect.setValue(value || '', true);
                    }
                });
            }
        },
        /* syncTomSelectWithAlpine(selectName, alpineObj, alpineKey) {
            let select = document.querySelector(`select[name="${selectName}"]`);
            if (select && select.tomSelectInstance) {
                select.tomSelectInstance.setValue(alpineObj[alpineKey] || '');
            }
            if (alpineObj.$watch) {
                alpineObj.$watch(alpineKey, value => {
                    let select = document.querySelector(`select[name="${selectName}"]`);
                    if (select && select.tomSelectInstance) {
                        select.tomSelectInstance.setValue(value || '');
                    }
                });
            }
        }, */
        initDatePicker(options = {}, selector = '.datepicker') {
            flatpickr(selector, {
                locale: window.datelocale,
                dateFormat: "Y-m-d",
                disableMobile: true,
                allowInput: true,
                /* parseDate: (datestr, format) => {
                    // 如果是 8 位數字就自己解析
                    if (/^\d{8}$/.test(datestr)) {
                        const y = datestr.slice(0, 4);
                        const m = datestr.slice(4, 6);
                        const d = datestr.slice(6, 8);
                        return new Date(`${y}-${m}-${d}`);
                    }
                    return flatpickr.parseDate(datestr, format); // 其他情況交給 flatpickr
                }, */
                parseDate: (datestr, format) => {
                    if (/^\d{7,8}$/.test(datestr)) {
                        let y, m, d;
                        if (datestr.length === 7) {
                            // 民國三位數年份
                            let rocYear = parseInt(datestr.slice(0, 3));
                            y = rocYear < 300 ? rocYear + 1911 : rocYear; // 判斷是否小於 300 才加
                            m = datestr.slice(3, 5);
                            d = datestr.slice(5, 7);
                        } else if (datestr.length === 8) {
                            // 民國四位數年份（少用）
                            let rocYear = parseInt(datestr.slice(0, 4));
                            y = rocYear < 300 ? rocYear + 1911 : rocYear;
                            m = datestr.slice(4, 6);
                            d = datestr.slice(6, 8);
                        }
                        return new Date(`${y}-${m}-${d}`);
                    }

                    return flatpickr.parseDate(datestr, format);
                },
                ...options
            });
        },
        initMonthPicker(options = {}) {
            flatpickr('.monthpicker', {
                locale: window.datelocale,
                disableMobile: true,
                plugins: [new monthSelectPlugin({
                    shorthand: true,
                    dateFormat: "Y-m",
                    altFormat: "F Y",
                    theme: "light"
                })],
                ...options
            });
        },
        //自動增高
        resize(el) { 
            el.style.height = 'auto'; 
            el.style.height = (el.scrollHeight + 8) + 'px';
        },
        initQuillEditor(selector = '.quilleditor') {
            document.querySelectorAll(selector).forEach(div => {
                // 尋找對應的隱藏欄位 (預設是 content)
                const targetInputId = div.dataset.target || 'content';
                const inputEl = document.getElementById(targetInputId) || 
                            div.parentElement.querySelector(`input[name="${targetInputId}"]`);

                            
                // ✅ 讀取 readonly/disabled 屬性
                const isReadonly = div.dataset.readonly === 'true';
                const isDisabled = div.dataset.disabled === 'true';
                
                // 如果沒有隱藏欄位,自動建立
                let hiddenInput = inputEl;
                if (!hiddenInput) {
                    hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = targetInputId;
                    hiddenInput.id = targetInputId;
                    div.parentElement.appendChild(hiddenInput);
                }
                
                const quill = new Quill(div, {
                    theme: 'snow',
                    modules: {
                        toolbar: [
                            ['bold', 'italic', 'underline', { 'header': [1, 2, 3, false] }, { 'list': 'ordered'}, { 'list': 'bullet' }, 'link', 'image'],
                        ]
                    },
                });
                
                // ✅ 設定 readonly/disabled
                if (isReadonly || isDisabled) {
                    quill.enable(false);
                }
                
                // 載入初始內容 (編輯模式)
                if (hiddenInput.value) {
                    quill.root.innerHTML = hiddenInput.value;
                }
                
                // 監聽內容變更,同步到隱藏欄位
                quill.on('text-change', () => {
                    hiddenInput.value = quill.root.innerHTML;
                });
                
                // ✅ 儲存實例以便動態控制
                div.quillInstance = quill;
                
            });
        },
        initTiptapEditor(selector = '.editor') {
            const editors = []

            document.querySelectorAll(selector).forEach(div => {
                const targetInputId = div.dataset.target
                const inputEl = document.getElementById(targetInputId)
                // 讀取 toolbar
                const toolbarArr = div.dataset.toolbar ? div.dataset.toolbar.split(',') : []

                const editor = new TiptapEditor({
                    element: div,
                    extensions: [
                        TiptapStarterKit,
                        TiptapImage,
                    ],
                    content: inputEl ? inputEl.value : '',
                    onUpdate({ editor }) {
                        if (inputEl) {
                            inputEl.value = editor.getHTML()
                        }
                    }
                })

                if (toolbarArr.length > 0) {
                    const toolbarContainer = document.createElement('div')
                    toolbarContainer.className = 'editor-toolbar mb-2 flex gap-2'

                    toolbarArr.forEach(action => {
                        const btn = document.createElement('button')
                        btn.type = 'button'
                        btn.innerText = action[0].toUpperCase() // 用首字母表示
                        btn.addEventListener('click', () => {
                            this.handleAction(editor, action)
                        })
                        toolbarContainer.appendChild(btn)
                    })

                    div.parentNode.insertBefore(toolbarContainer, div)
                }

                editors.push(editor)
            })

            return editors // 如果你想保留 Editor instance
        },

        handleAction(editor, action) {
            switch(action) {
                case 'bold':
                    editor.chain().focus().toggleBold().run()
                    break
                case 'italic':
                    editor.chain().focus().toggleItalic().run()
                    break
                case 'underline':
                    editor.chain().focus().toggleUnderline().run()
                    break
                case 'heading':
                    editor.chain().focus().toggleHeading({ level: 2 }).run()
                    break
                case 'bulletList':
                    editor.chain().focus().toggleBulletList().run()
                    break
                case 'orderedList':
                    editor.chain().focus().toggleOrderedList().run()
                    break
                case 'image':
                    const url = prompt('Image URL:')
                    if (url) editor.chain().focus().setImage({ src: url }).run()
                    break
                default:
                    console.warn('Unknown action', action)
            }
        },


        filepondInstances: new Map(),
        //初始化 FilePond
        initFilePond(options = {}, selector = 'filepond') {
            this.$root.querySelectorAll(`input.${selector}:not(.fileponded)`).forEach(input => {
                input.classList.add('fileponded');
                const isRequired = input.dataset.filepondRequired === 'true';
                
                const defaultOptions = {
                    labelIdle: '拖曳檔案至此或 <span class="filepond--label-action">點擊上傳</span>',
                    labelFileProcessing: '上傳中',
                    labelFileProcessingComplete: '上傳完成',
                    labelTapToCancel: '點擊取消',
                    labelTapToRetry: '點擊重試',
                    labelTapToUndo: '點擊撤銷',
                    labelButtonRemoveItem: '移除',
                    labelButtonAbortItemLoad: '中止',
                    labelButtonRetryItemLoad: '重試',
                    labelButtonAbortItemProcessing: '取消',
                    labelButtonUndoItemProcessing: '撤銷',
                    labelButtonRetryItemProcessing: '重試',
                    labelButtonProcessItem: '上傳',

                    // ✅ 加入檔案大小錯誤訊息
                    labelMaxFileSizeExceeded: '檔案太大',
                    labelMaxFileSize: '檔案大小上限為 {filesize}',
                    
                    // ✅ 加入檔案數量錯誤訊息
                    labelMaxTotalFileSizeExceeded: '超過總檔案大小上限',
                    labelMaxTotalFileSize: '總檔案大小上限為 {filesize}',

                    styleButtonRemoveItemPosition: 'right',// 移除按鈕位置
                    itemInsertLocation: 'after', // 新增檔案位置
                    
                    allowImagePreview: false,
                    allowMultiple: input.hasAttribute('multiple'),
                    maxFiles: input.dataset.maxFiles ? parseInt(input.dataset.maxFiles) : 10,
                    maxFileSize: input.dataset.maxFileSize || '50MB',
                    
                    acceptedFileTypes: input.dataset.acceptedFileTypes 
                        ? (input.dataset.acceptedFileTypes === '' 
                            ? null  // ✅ 空字串時設為 null = 不限制
                            : input.dataset.acceptedFileTypes.split(',').map(type => type.trim())
                        )
                        : [
                            'image/*',
                            'application/pdf',
                            'application/msword',
                            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            'application/vnd.ms-excel',
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/zip',
                            'application/x-zip-compressed',
                            'image/vnd.dwg',
                            'application/acad',
                            'application/x-acad',
                            'application/autocad_dwg',
                            'image/x-dwg',
                        ],
                    allowFileTypeValidation: input.dataset.acceptedFileTypes !== '',
                    
                    fileValidateTypeLabelExpectedTypes: '支援 {allTypes}',
                    fileValidateTypeLabelExpectedTypesMap: {
                        'image/*': '圖片',
                        'application/pdf': 'PDF',
                        'application/msword': 'Word (.doc)',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document': 'Word (.docx)',
                        'application/vnd.ms-excel': 'Excel (.xls)',
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet': 'Excel (.xlsx)',
                        'image/vnd.dwg': 'AutoCAD (.dwg)',
                        'application/acad': 'AutoCAD (.dwg)',
                    },
                    
                    server: {
                        process: {
                            url: input.dataset.uploadUrl || '/upload-temp',
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
                            },
                            onload: (response) => {
                                try {
                                    const data = JSON.parse(response);
                                    return data.serverId || data.id || data.path;
                                } catch (e) {
                                    console.error('上傳回應解析錯誤:', e);
                                    throw new Error('伺服器回應格式錯誤');
                                }
                            },
                            onerror: (response) => {
                                console.error('上傳錯誤:', response);
                                try {
                                    const error = JSON.parse(response);
                                    return error.message || '上傳失敗';
                                } catch {
                                    return '上傳失敗,請重試';
                                }
                            }
                        },
                        revert: {
                            url: input.dataset.deleteUrl || '/delete-temp',
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
                            },
                            onload: (response) => {
                                console.log('檔案已撤銷上傳');
                            }
                        },
                        load: {
                            url: input.dataset.loadUrl || '/load-temp/',
                            method: 'GET',
                        }
                    },
                    onupdatefiles: (files) => {
                        setTimeout(() => {
                            const items = document.querySelectorAll('.filepond--item');
                            files.forEach((file, index) => {
                                const item = items[index];
                                if (!item) return;
                                
                                // 判斷副檔名
                                const ext = file.filename.split('.').pop().toLowerCase();
                                let type = 'other';
                                if (['jpg','jpeg','png','gif','webp'].includes(ext)) type = 'image';
                                else if (['doc','docx'].includes(ext)) type = 'word';
                                else if (['xls','xlsx'].includes(ext)) type = 'excel';
                                else if (ext === 'pdf') type = 'pdf';
                                //else if (ext === 'zip') type = 'zip';
                                else if (['zip','7z'].includes(ext)) type = 'zip';
                                else if (ext === 'dwg') type = 'dwg';
                                // 設 metadata 給後端
                                file.setMetadata('fileType', type);
                                file.setMetadata('fileExt', ext);

                                // 設 DOM data attribute 給 CSS
                                item.setAttribute('data-file-type', type);
                            });
                        }, 50);
                    },
                    
                    onremovefile: (error, file) => {
                        if (error) {
                            console.error('移除檔案錯誤:', error);
                            return;
                        }
                        console.log('檔案已移除:', file.filename);
                        input.dispatchEvent(new CustomEvent('filepond:removefile', { 
                            detail: { file },
                            bubbles: true 
                        }));
                    },
                    
                    onprocessfile: (error, file) => {
                        if (error) {
                            console.error('處理檔案錯誤:', error);
                            return;
                        }
                        console.log('檔案上傳完成:', file.serverId);
                        input.dispatchEvent(new CustomEvent('filepond:processfile', { 
                            detail: { 
                                file,
                                serverId: file.serverId 
                            },
                            bubbles: true 
                        }));
                    },
                    
                    onerror: (error, file) => {
                        console.error('FilePond 錯誤:', error, file);
                    }
                };
                
                const pond = FilePond.create(input, {
                    ...defaultOptions,
                    ...options,
                });
                
                input.filePondInstance = pond;
                
                const name = input.name || `filepond_${this.filepondInstances.size}`;
                this.filepondInstances.set(name, {
                    element: input,
                    pond: pond,
                    isRequired: isRequired,
                    name: name
                });
                
                // 載入預設檔案
                if (input.dataset.files) {
                    try {
                        const files = JSON.parse(input.dataset.files);
                        if (Array.isArray(files) && files.length > 0) {
                            pond.setOptions({
                                files: files.map(file => ({
                                    source: file.serverId || file.id || file.path,
                                    options: {
                                        type: 'local',
                                        file: {
                                            name: file.name || file.filename || 'unknown',
                                            size: file.size || 0,
                                        },
                                        metadata: {
                                            poster: file.url
                                        }
                                    }
                                }))
                            });
                        }
                    } catch (e) {
                        console.error('載入預設檔案失敗:', e, input.dataset.files);
                    }
                }
            });
        },
        // ✅ 改進:支援多種查找方式
        validateFilePond(nameOrSelector, is_notyf) {
            console.log('🔍 驗證 FilePond:', nameOrSelector);
            
            is_notyf = is_notyf !== false; // 預設為 true
            let instance = null;
            
            // 策略 1: 用 name 從 Map 查找
            if (this.filepondInstances.has(nameOrSelector)) {
                instance = this.filepondInstances.get(nameOrSelector);
                console.log('✅ 從 Map 找到實例:', nameOrSelector);
            }
            
            // 策略 2: 用選擇器查找
            if (!instance) {
                const input = document.querySelector(nameOrSelector);
                if (input?.filePondInstance) {
                    instance = {
                        element: input,
                        pond: input.filePondInstance,
                        isRequired: input.dataset.filepondRequired === 'true',
                        name: input.name
                    };
                    console.log('✅ 用選擇器找到實例:', nameOrSelector);
                }
            }
            
            // 策略 3: 遍歷所有實例找 required 的
            if (!instance && nameOrSelector === 'required') {
                for (const [key, inst] of this.filepondInstances) {
                    if (inst.isRequired) {
                        instance = inst;
                        console.log('✅ 找到必填實例:', key);
                        break;
                    }
                }
            }
            
            if (!instance || !instance.pond) {
                console.error('❌ 找不到 FilePond 實例:', nameOrSelector);
                console.log('📦 可用的實例:', Array.from(this.filepondInstances.keys()));
                notyf.error('附件上傳功能異常');
                return false;
            }
            
            const pond = instance.pond;
            const files = pond.getFiles();
            
            console.log('📁 FilePond 檔案:', files.map(f => ({
                name: f.filename,
                status: f.status
            })));
            
            const validFiles = files.filter(file => 
                file.status === FilePond.FileStatus.PROCESSING_COMPLETE ||
                file.status === FilePond.FileStatus.IDLE
            );
            
            if (validFiles.length === 0) {
                console.log('❌ 沒有有效檔案');
                if (is_notyf) {
                    notyf.error('請至少上傳一個附件');
                }

                // 滾動到 FilePond
                const filepondRoot = instance.element.parentElement?.querySelector('.filepond--root');
                if (filepondRoot) {
                    filepondRoot.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                
                return false;
            }
            
            console.log('✅ 驗證通過,有效檔案數:', validFiles.length);
            return true;
        },
        
        // ✅ 改進:支援多種查找方式
        getFilePondServerIds(nameOrSelector) {
            let instance = null;
            
            // 用 name 從 Map 查找
            if (this.filepondInstances.has(nameOrSelector)) {
                instance = this.filepondInstances.get(nameOrSelector);
            }
            
            // 用選擇器查找
            if (!instance) {
                const input = document.querySelector(nameOrSelector);
                if (input?.filePondInstance) {
                    instance = {
                        pond: input.filePondInstance
                    };
                }
            }
            
            if (!instance?.pond) {
                console.warn('找不到 FilePond 實例:', nameOrSelector);
                return [];
            }
            
            return instance.pond.getFiles()
                .filter(file => 
                    file.status === FilePond.FileStatus.PROCESSING_COMPLETE ||
                    file.status === FilePond.FileStatus.IDLE
                )
                .map(file => file.serverId);
        },
    };
}