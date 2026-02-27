<x-approval-form :allData="$allData" width="1200px">
    <div class="grid grid-cols-12 md:grid-cols-12 gap-3">
        <!--卷號-->
        <x-approval.input c="6" m="3" field="contractno" label="卷號" readonly disabled/>
        <!--申請人-->
        <x-approval.input c="6" m="3" field="creator_name" label="申請人" disabled />
        <!--部門-->
        <x-approval.input c="6" m="3" field="creator_dept_name" label="申請部門" disabled />
        <!--申請日期-->
        <x-approval.input c="6" m="3" field="created_date" label="申請日期" disabled />      
        <!--客戶名稱-->
        <x-approval.input c="6" m="4" field="customer_name" label="客戶名稱" readonly  />
        <!--案件名稱-->
        <x-approval.input c="6" m="4" field="case_name" label="案件名稱" readonly  />
        <!--營業員-->
        <x-approval.input c="6" m="4" field="salesman_display" label="營業員" readonly  />        
        <!--縣市-->
        <x-approval.input c="6" m="3" field="city" label="縣市" readonly />
        <!--鄉鎮區-->
        <x-approval.input c="6" m="3" field="region" label="鄉鎮區" readonly />
        <!--工地地址-->
        <x-approval.input c="12" m="6" field="address" label="工地地址" readonly />
        <!--總牌價-->
        <x-approval.input c="6" m="3" field="price_lowest" label="總牌價" readonly />
        <!--總台數-->
        <x-approval.input c="6" m="3" field="total_units" label="總台數" readonly />
        <!--預計成交日-->
        <x-approval.input c="6" m="3" field="predeal_date" label="預計成交日" readonly />
        <!--流失原因-->
        <x-approval.select c="6" m="3" field="loss_reason" label="流失原因" disabled="!isStart" required>
            <option value="">請選擇</option>
            @foreach($allData['options']['loss_reasons'] as $id => $reason)
                <option value="{{ $id }}">{{ $reason }}</option>
            @endforeach
        </x-approval.select>
        <!--流失說明-->
        <x-approval.textarea c="12" m="12" field="note" label="流失說明" disabled="!isStart" rows="4" placeholder="請輸入流失說明" resize/>
    </div>
</x-approval-form>
