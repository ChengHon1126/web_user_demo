<form x-data="form({{ $data->handle_status === 'handled' ? 'true' : 'false' }})" method="dialog" autocomplete="off" @submit.prevent="submit"
    class="mx-auto w-full min-w-[320px] max-w-md">


    <input type="hidden" name="id" :value="{{ $data->id }}">

    <div class="modal-header">
        <h3 x-ref="title" class="text-lg pb-1.5">處理自動排程紀錄</h3>
    </div>

    <div class="modal-body space-y-2">
        <fieldset class="fieldset">
            {{-- 當前處理人員 --}}
            <div>
                <label class="label">當前操作處理人員</label>
                <p class="text-gray-700 font-medium text-lg">{{ Auth::user()->name }}({{ Auth::user()->account_id }})
                </p>
            </div>

            {{-- 作業名稱 --}}
            <div>
                <label class="label">作業名稱</label>
                <p class="text-gray-700 font-medium text-lg">{{ $data->job_name }}</p>
            </div>

            {{-- Host(主機名稱) --}}
            <div>
                <label class="label">Host(主機名稱)</label>
                <p class="text-gray-700 font-medium text-lg">{{ $data->host }}</p>
            </div>

            {{-- 排程執行狀態 --}}
            <div>
                <label class="label">排程執行狀態</label>
                <p class="text-gray-700 font-medium text-lg">{{ $data->status }}</p>
            </div>

            {{-- 是否重啟 --}}
            <div x-data="{ isRestart: {{ !empty($data->retried) && $data->retried ? 'true' : 'false' }} }">

                {{-- 標題 + checkbox（分成兩行） --}}
                <div class="mt-2 space-y-2" x-show="!isReadonly">
                    <label class="label block">是否重啟排程</label>

                    <label class="checkbox-wrapper flex items-center space-x-2">
                        <input type="checkbox" name="retried" value="1" x-model="isRestart">
                        <span class="text-sm">是否重啟排程</span>
                    </label>
                </div>

                {{-- 重啟時間 --}}
                <div class="mt-2" x-show="isRestart && !isReadonly" x-transition>
                    <label class="label" for="retried_at">重啟時間</label>
                    <input type="text" id="retried_at" name="retried_at" class="input w-full flatpickr"
                        placeholder="選擇重啟時間"
                        value="{{ !empty($data->retried_at) ? \Carbon\Carbon::parse($data->retried_at)->format('Y-m-d H:i') : '' }}">
                </div>

                {{-- Readonly 顯示 --}}
                <div class="mt-2" x-show="isReadonly">
                    <label class="label">重啟時間</label>
                    <p class="text-gray-700 font-medium text-lg">
                        {{ $data->retried_at ?? '無' }}
                    </p>
                </div>
            </div>


            {{-- 處理狀態 --}}
            <div class="flex flex-col space-y-2 mt-2">
                <label class="label">處理狀態</label>

                {{-- 可修改狀態 --}}
                <template x-if="!isReadonly && '{{ $data->handle_status }}' !== 'handled'">
                    <div class="flex items-center space-x-2">
                        <label class="checkbox-wrapper">
                            <input type="radio" name="handle_status" value="handled"
                                {{ $data->handle_status === 'handled' ? 'checked' : '' }}>
                            <span class="text-sm text-green-600 font-medium text-lg">已處理</span>
                        </label>

                        <label class="checkbox-wrapper">
                            <input type="radio" name="handle_status" value="processing"
                                {{ $data->handle_status === 'processing' ? 'checked' : '' }}>
                            <span class="text-sm text-yellow-600 font-medium text-lg">處理中</span>
                        </label>
                    </div>
                </template>


                {{-- 只顯示狀態 --}}
                <template x-if="isReadonly">
                    <p class="text-gray-700 font-medium text-lg">
                        {{ $data->handle_status === 'handled'
                            ? '已處理'
                            : ($data->handle_status === 'processing'
                                ? '處理中'
                                : '待處理') }}
                    </p>
                </template>

            </div>


            {{-- 處理訊息 --}}
            <div class="flex flex-col space-y-2 mt-2">
                <label class="label">處理訊息 (排查異常)</label>

                {{-- 編輯模式 --}}
                <textarea x-show="!isReadonly" x-model="message" name="message"
                    class="mt-2 textarea w-full py-2 resize-none whitespace-pre-wrap break-words" style="min-height: 100px;"
                    rows="4" x-init="resize($el)" @input="resize($el)" x-effect="message && resize($el)">
    </textarea>

                {{-- 已處理：唯讀顯示 --}}
                <template x-if="isReadonly">
                    <p
                        class="text-gray-700 font-medium text-lg whitespace-pre-wrap break-words bg-gray-100 p-2 rounded">
                        {{ $data->message ?? '無' }}
                    </p>
                </template>
            </div>


            <script>
                function resize(el) {
                    if (!el) return;
                    el.style.height = 'auto'; // 先重置
                    el.style.height = el.scrollHeight + 'px'; // 根據內容自動調整
                }
            </script>


            {{-- 錯誤訊息 --}}
            <div class="flex flex-col space-y-2 mt-2">
                <label class="label">錯誤訊息</label>
                <p class="text-gray-700 font-medium text-lg">{{ $data->exception }}</p>
            </div>

            {{-- 開始 / 結束時間 --}}
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="label">開始時間</label>
                    <p class="text-gray-700 font-medium text-lg">{{ $data->started_at }}</p>
                </div>
                <div>
                    <label class="label">結束時間</label>
                    <p class="text-gray-700 font-medium text-lg">{{ $data->finished_at }}</p>
                </div>
            </div>

            {{-- 處理人員/時間 --}}
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="label">最後更新人員</label>
                    <p class="text-gray-700 font-medium text-lg">{{ $data->updated_by_name ?? '' }}</p>
                </div>
                <div>
                    <label class="label">最後更新時間</label>
                    <p class="text-gray-700 font-medium text-lg">{{ $data->updated_at ?? '無' }}</p>
                </div>
            </div>

        </fieldset>
    </div>

    {{-- 儲存按鈕 --}}
    <div class="modal-footer" x-show="!isReadonly">
        <button type="submit" class="btn btn-accent flex-1" x-ref="btn">儲存</button>
    </div>
</form>
