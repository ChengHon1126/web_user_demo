<form x-data="form()" method="dialog" autocomplete="off" @submit.prevent="submit">
    {{-- <input type="text"> --}}
    <div class="modal-header">
        <h3 x-ref="title" class="text-lg pb-1.5">{{ $title }}</h3>
    </div>
    <div class="modal-body">
        <fieldset class="fieldset">
            <div class="grid grid-cols-9 gap-2">
                <div class="col-span-2">
                    <label class="label">獎金版本</label>
                    <select name="bonus_version_id" id="" class="tomselect">
                        @foreach ($version as $ver)
                            <option value="{{ $ver->id }}">{{ $ver->version }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-span-2">
                    <label class="label">客戶類型</label>
                    <select name="customer_type_id" id="" class="tomselect">
                        @foreach ($customer_type as $type)
                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-span-3">
                    <label class="label">客戶類別</label>
                    <select name="contract_type_id" id="" class="tomselect">
                        @foreach ($contract_type as $type)
                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-2">
                    <label class="label">電梯類型</label>
                    <select name="elevator_type_id" id="" class="tomselect">
                        @foreach ($elevator_type as $type)
                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-9 gap-2">

            </div>
            <!-- 折扣率條件 -->
            <div class="mt-3">
                <label class="label">折扣率條件</label>
                <div class="flex items-center flex-wrap gap-2">
                    <span class="text-sm text-gray-600">x</span>

                    <select x-model="condA.op" class="select select-sm w-24">
                        {{-- <option value=">="> >= </option> --}}
                        <option value=">"> > </option>
                    </select>

                    <input type="number" step="0.1" min="0" max="100" x-model.number="condA.val"
                        name="discount_min" class="input input-sm w-28" placeholder="例：90">

                    <span class="text-sm text-gray-600">且</span>

                    <select x-model="condB.op" class="select select-sm w-24">
                        {{-- <option value="<">
                            < </option> --}}

                        <option value="<=">
                            <= </option>
                    </select>

                    <input type="number" step="0.1" min="0" max="100" x-model.number="condB.val"
                        name="discount_max" class="input input-sm w-28" placeholder="例：100">

                    <span class="text-xs text-gray-500 ml-2">
                        範例：x >= 90% 且 x < 100%（90%~未滿100%） </span>
                </div>

                <!-- 立即顯示條件預覽 -->
                <div class="mt-2 text-xs text-gray-700">
                    預覽：
                    <span x-text="previewRangePercent()"></span>
                </div>
            </div>
            <div class="grid grid-cols-9 gap-2">
                <div class="col-span-3">
                    <label class="label">獎金係數</label>
                    <input type="text" name="bonus_rate" class="input w-full">
                </div>
            </div>
        </fieldset>

    </div>
    <span class="text-sm text-gray-500 mt-1">全部以百分比做為單位 %</span>
    <div class="modal-footer">
        <button type="submit" class="btn btn-accent flex-1" x-ref="btn">儲存</button>
    </div>
</form>
