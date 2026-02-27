//Form共用模組 (請勿自行更改)
export function formMixin() {
    return {
        isEdit: false,
        Id: null,
        errors: {}, // 儲存驗證錯誤
        // 初始化資料 isEdit, Id
        initData() {
            const idInput = this.$el.querySelector('input[name="id"]');
            if (idInput && idInput.value) {
                this.isEdit = true;
                this.Id = idInput.value;
            }
        },
        // 初始化表單值
        initFormValue(fieldName, propertyName, defaultValue = '') {
            const element = this.$el.querySelector(`[name="${fieldName}"]`);
            if (element) {
                this[propertyName] = element.value || defaultValue;
                return element.value || defaultValue;
            }
            this[propertyName] = defaultValue;
            return defaultValue; 
        },
        // 重新整理table
        refreshTable() {
            const appInstance = Alpine.$data(document.querySelector('body'));
            appInstance.refreshTable();
        },
        // 關閉Modal
        closeModal() {
            const modal = this.$el.closest('[id^="modal-"]');
            if (modal) {
                GlobalModal.destroyById(modal.id);
            }
        },

        /***************************************************************************/

        // 取得請求 URL
        getUrl(baseUrl) {
            return this.isEdit ? `${baseUrl}/${this.Id}` : baseUrl;
        },
        // 取得表單的 JSON 資料
        getJsonData(formElement = null) {
            const form = formElement || this.$el;
            /* const formData = new FormData(form);
            const queryString = new URLSearchParams(formData).toString();
            console.log(formData)
            const data = qs.parse(queryString); */
            const data = formDataToJSON.toJson(form);
            return JSON.stringify(data);
        },
        // 取得請求方法
        getMethod() {
            return this.isEdit ? 'PUT' : 'POST';
        },
        getHeaders(additionalHeaders = {}) {
            const headers = {};
            // 取 CSRF Token
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
            if (csrfToken) {
                headers['X-CSRF-TOKEN'] = csrfToken;
            }
            // 合併額外 headers
            return { ...headers, ...additionalHeaders };
        },
        // 專門給 JSON 請求用的 headers
        getJsonHeaders(additionalHeaders = {}) {
            const headers = {
                'Content-Type': 'application/json'
            };

            // 添加 CSRF Token
            const csrfToken = document.querySelector('meta[name="csrf-token"]');
            if (csrfToken) {
                headers['X-CSRF-TOKEN'] = csrfToken.content;
            }

            // 合併額外的 headers
            return { ...headers, ...additionalHeaders };
        },


        /***************************************************************************/

        // 清除所有錯誤訊息
        clearErrors() {
            this.errors = {};
            // 移除視覺錯誤樣式
            this.$el.querySelectorAll('.error').forEach(el => {
                el.classList.remove('error');
            });
            this.$el.querySelectorAll('.error-message').forEach(el => {
                el.remove();
            });
        },

        // 設定單個欄位的錯誤
        setError(fieldName, message) {
            this.errors[fieldName] = message;
            this.showFieldError(fieldName, message);
        },
        // 顯示欄位錯誤
        showFieldError(fieldName, message) {
            const field = this.$el.querySelector(`[name="${fieldName}"]`);
            if (field) {
                field.classList.add('error');

                // 移除舊的錯誤訊息
                const oldError = field.parentNode.querySelector('.error-message');
                if (oldError) {
                    oldError.remove();
                }

                // 添加新的錯誤訊息
                const errorElement = document.createElement('div');
                errorElement.className = 'error-message text-red-500 text-sm mt-1 basis-full';
                errorElement.textContent = message;
                field.parentNode.appendChild(errorElement);
            }
        },

        // 驗證單個欄位
        validateField(fieldName, value, rules) {
            for (const rule of rules) {
                const result = this.applyValidationRule(rule, value, fieldName);
                if (result !== true) {
                    return result; // 回傳錯誤訊息
                }
            }
            return true; // 驗證通過
        },

        // 應用驗證規則
        applyValidationRule(rule, value, fieldName) {
            
            const field = this.$el.querySelector(`[name="${fieldName}"]`);
            //沒有此欄位
            if(!field){
                console.log(`欄位 ${fieldName} 不存在，跳過驗證`);
                return true;
            }
            // 跳過 disabled 欄位的驗證
            if (field && field.disabled) {
                console.log(`欄位 ${fieldName} 已被禁用，跳過驗證`);
                return true;
            }

            switch (rule.type) {
                case 'required':
                    if (!value || value.toString().trim() === '') {
                        return rule.message || `${fieldName} 為必填欄位`;
                    }
                    break;

                case 'minLength':
                    if (value && value.length < rule.min) {
                        return rule.message || `${fieldName} 最少需要 ${rule.min} 個字元`;
                    }
                    break;

                case 'maxLength':
                    if (value && value.length > rule.max) {
                        return rule.message || `${fieldName} 最多只能 ${rule.max} 個字元`;
                    }
                    break;

                case 'email':
                    if (value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
                        return rule.message || `${fieldName} 格式不正確`;
                    }
                    break;

                case 'url':
                    if (value && !/^https?:\/\/.+/.test(value)) {
                        return rule.message || `${fieldName} 必須是有效的 URL`;
                    }
                    break;

                case 'pattern':
                    if (value && !rule.regex.test(value)) {
                        return rule.message || `${fieldName} 格式不正確`;
                    }
                    break;

                case 'custom':
                    if (rule.validator && typeof rule.validator === 'function') {
                        const result = rule.validator(value, fieldName);
                        if (result !== true) {
                            return result;
                        }
                    }
                    break;
            }
            return true;
        },

        // 驗證整個表單
        validateForm(validationRules = {}) {
            this.clearErrors();

            const formData = Object.fromEntries(new FormData(this.$el));
            let hasErrors = false;

            for (const [fieldName, rules] of Object.entries(validationRules)) {
                const value = formData[fieldName];
                const result = this.validateField(fieldName, value, rules);

                if (result !== true) {
                    this.setError(fieldName, result);
                    hasErrors = true;
                }
                //console.log(fieldName,hasErrors);
            }
            return !hasErrors;
        },


        // 按鈕狀態管理
        setButtonState(text = null, disabled = false, event = null) {
            const submitButtons = this.$el.querySelectorAll('button[type="submit"], input[type="submit"]');
            submitButtons.forEach(btn => {                
                // 判斷是否為觸發事件的按鈕
                const isClickedBtn = event && (btn === event.submitter);
                /* dd(event.submitter)
                debugger; */
                /* if (isClickedBtn && text !== null) {
                    // 只有被點擊的按鈕顯示動畫和文字
                    btn.dataset.originalText = btn.textContent;
                    btn.innerHTML = `<div class="w-4 h-4 border-2 border-gray border-t-transparent rounded-full animate-spin spinners"></div> ${text}`;
                    btn.disabled = disabled;
                    btn.classList.add('bg-gray-300', 'text-gray-500');
                } else {
                    // 其他 submit 按鈕只設為 disabled 並加灰色
                    if (text === null && btn.dataset.originalText) {
                        btn.textContent = btn.dataset.originalText;
                    }
                    btn.disabled = disabled;
                    btn.classList.add('bg-gray-300', 'text-gray-500');
                } */

                // 如果有傳入文字才改
                if (text !== null) {
                    // 記住原本文字
                    btn.dataset.originalText = btn.textContent;
                    if (isClickedBtn){
                        btn.innerHTML = `<div class="w-4 h-4 border-2 border-gray border-t-transparent rounded-full animate-spin spinners"></div> ${text}`;
                    }
                    btn.classList.add('btn-disabled');
                } else {
                    // 沒傳入就還原
                    btn.textContent = btn.dataset.originalText;
                    btn.classList.remove('btn-disabled');
                }
                btn.disabled = disabled;
            });
        },

        // 成功處理
        handleSubmitSuccess(customSuccessHandler = null, result = null) {

            if (customSuccessHandler && typeof customSuccessHandler === 'function') {
                customSuccessHandler(result);
            } else {
                this.refreshTable();
                this.closeModal();
                notyf.success(`儲存成功`);
            }
        },

        // 錯誤處理
        handleSubmitError(error, customErrorHandler = null) {
            console.error('提交錯誤:', error);

            // 恢復按鈕狀態
            this.setButtonState(null, false);

            // 處理後端驗證錯誤
            if (error.response && error.response.status === 422) {
                // Laravel 驗證錯誤
                const validationErrors = error.response.data.errors;
                for (const [field, messages] of Object.entries(validationErrors)) {
                    this.setError(field, messages[0]);
                }
            } else if (customErrorHandler && typeof customErrorHandler === 'function') {
                customErrorHandler(error);
            } else {
                let errorTitle = '儲存失敗';
                let errorText = error.message;

                // 根據錯誤類型顯示不同訊息
                if (error.name === 'TypeError') {
                    errorTitle = '網路錯誤';
                    errorText = '請檢查網路連線或稍後再試';
                } else if (error.message.includes('HTTP 錯誤')) {
                    errorTitle = '伺服器錯誤';
                    errorText = error.message;
                    //errorText = '伺服器暫時無法處理請求，請稍後再試';
                }

                if (window.auth.roles.includes('超級管理員')) {
                    errorText = error.message;
                }

                Swal.fire({
                    title: errorTitle,
                    text: errorText,
                    icon: 'error',
                    confirmButtonText: '確定',
                    confirmButtonColor: '#ef4444',
                    //footer: '如果問題持續發生，請聯繫系統管理員'
                });
                console.error('錯誤詳情:', error.message);
                //alert('儲存失敗: ' + error.message);
            }
        },

        /***************************************************************************/

        // 通用的 submit 方法
        async submitForm(baseUrl, options = {}) {
            //console.log('提交表單到:', baseUrl);
            const {
                keepUrl = false,
                method = null,
                validation = {},// 驗證規則
                beforeSubmit = null,
                processData = null,//處理特殊資料格式用
                afterSuccess = null,
                afterError = null,
                event = null,
            } = options;

            // 1.前端驗證
            if (Object.keys(validation).length > 0) {
                const isValid = this.validateForm(validation);
                //console.log('isValid:', isValid);
                if (!isValid) {
                    notyf.error(`請檢查錯誤欄位`);
                    return;
                }
            }
            //console.log('2提交表單');

            // 2.執行提交前的處理
            if (beforeSubmit && typeof beforeSubmit === 'function') {
                const shouldContinue = await beforeSubmit();
                if (shouldContinue === false) return;
            }

            // 3. 設定按鈕狀態
            this.setButtonState('處理中...', true, event);

            const url = keepUrl ? baseUrl : this.getUrl(baseUrl);
            const formData = new FormData(this.$el); 

            // 檢查是否有swalForm，有的話也加入FormData合併
            const swalForm = document.querySelector('#swalForm');
            if (swalForm) {
                const swalFormData = new FormData(swalForm); 
                for (const [key, value] of swalFormData.entries()) {
                    formData.append(key, value);
                }
            }

            /* let hasFile = false;
            dd(formData);
            for (let [key, value] of formData.entries()) {
                if (value instanceof File) {
                    dd('發現檔案欄位:', key, value);
                    hasFile = true;
                    break;
                }
            } */
            let requestBody;
            let requestHeaders;
            let requestMethod;

            requestMethod = 'POST';
            requestHeaders = this.getHeaders();
            if (processData && typeof processData === 'function') {
                processData(formData);
            }
            // 如果是編輯模式，需要加上 _method
            if (this.isEdit) {
                formData.append('_method', 'PUT');
            }
            requestBody = formData;


            /* if (hasFile) {
                dd('有檔案');
                // 有檔案時使用 FormData
                requestMethod = 'POST';
                requestHeaders = this.getHeaders(); // 不包含 Content-Type，讓瀏覽器自動設定

                if (processData && typeof processData === 'function') {
                    // 將 FormData 轉成物件
                    const dataObject = {};
                    for (let [key, value] of formData.entries()) {
                        if (!(value instanceof File)) {
                            dataObject[key] = value;
                        }
                    }
                    
                    // 執行 processData
                    const processedData = processData(dataObject);
                    
                    // 建立新的 FormData
                    const newFormData = new FormData();
                    
                    // 加入處理後的資料
                    Object.entries(processedData).forEach(([key, value]) => {
                        if (value !== null && value !== undefined) {
                            newFormData.append(key, value);
                        }
                    });
                    
                    // 保留原本的檔案
                    for (let [key, value] of formData.entries()) {
                        if (value instanceof File && value.size > 0) {
                            newFormData.set(key, value);
                        }
                    }
                    
                    requestBody = newFormData;
                } else {
                    requestBody = formData;
                }

                // 如果是編輯模式，需要加上 _method
                if (this.isEdit) {
                    requestBody.append('_method', 'PUT');
                }
            } else {
                dd('沒檔案');
                // 沒有檔案時使用 JSON
                let jsonData = this.getJsonData();
                console.log('jsonData',jsonData);
                // 處理資料
                if (processData && typeof processData === 'function') {
                    const data = JSON.parse(jsonData);
                    const processedData = processData(data);
                    jsonData = JSON.stringify(processedData);
                }
                requestMethod = method || this.getMethod();
                requestBody = jsonData;
                requestHeaders = this.getJsonHeaders();
            } */

            
            //console.log('requestBody',requestBody);

            try {
                const response = await fetch(url, {
                    method: requestMethod,
                    headers: requestHeaders,
                    body: requestBody
                });

                if (!response.ok) {
                    const errorData = await response.json();
                    if (response.status === 422) {
                        // Laravel 驗證錯誤
                        if (errorData.errors) {
                            // 標準的 Laravel 驗證錯誤（物件格式）
                            for (const [field, messages] of Object.entries(errorData.errors)) {
                                this.setError(field, messages[0]);
                            }
                        } else if (errorData.message) {
                            // 自訂驗證錯誤（字串格式），直接顯示通知
                            notyf.error(errorData.message);
                        }
                        this.setButtonState(null, false);
                        return;
                    }
                    throw new Error(`${errorData.message}`);
                }

                const result = await response.json();

                if (result.success) {
                    this.handleSubmitSuccess(afterSuccess, result);
                } else {
                    throw new Error(result.message || '儲存失敗');
                }
            } catch (error) {
                this.handleSubmitError(error, afterError);
            }
        }

        /**使用範例***********************************************
         * 如果有檔案上傳，會自動採用FormData格式，否則使用JSON格式
         * 
        async submit(e) {
            await this.submitForm('/admin/example', {
                // HTTP 方法 (可選，會覆蓋預設的 POST/PUT 邏輯)
                method: 'PATCH',
                
                // 前端驗證規則
                validation: {
                    name: { required: true, minLength: 2 },
                    email: { required: true, email: true }
                },
                // 提交前處理
                beforeSubmit: () => {
                    console.log('準備提交...');
                    return confirm('確定要儲存嗎？');
                },
                // 資料處理
                processData: (data) => {
                    // 處理提交的資料
                    return {
                        ...data,
                        additionalField: '新增的欄位'
                    };
                },
                // 成功後處理
                afterSuccess: (result) => {
                    // 自訂成功邏輯，會覆蓋預設的 refreshTable + closeModal
                    console.log('表單提交成功:', result);
                },
                // 錯誤處理
                afterError: (error) => {                   
                    // 自訂錯誤處理，會覆蓋預設的 alert
                    console.error('表單提交失敗:', error);
                },
            });
        }
        ********************************************************/

















    };
}