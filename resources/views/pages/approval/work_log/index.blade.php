<x-approval-form :allData="$allData" width="850px">
    <div class="nopermission-alert" style="display:none;">
        <x-approval.nopermission Xtext="msgText"/>
    </div>
    <div class="grid grid-cols-3 md:grid-cols-3 gap-2">
        <input type="hidden" name="isManager" :value="mainData.isManager" :disabled="!isCreate" />
        <input type="hidden" name="area_no" :value="mainData.creator_area_no" :disabled="!isCreate" />
        <!--日誌日期-->
        <x-approval.input c="3" m="1" field="application_date" class="datepicker" label="日誌日期" disabled="!isStart" />
        <!--填寫日期-->
        <x-approval.input c="3" m="1" field="created_date" label="填寫日期" disabled />
        <!--填寫人-->
        <x-approval.input c="3" m="1" field="creator_name" label="填寫人" disabled />
        <!--工作內容(上午)-->
        <x-approval.textarea c="3" m="3" field="content_morning" label="工作內容(上午)" disabled="!isStart" required resize rows="7" />
        <!--工作內容(下午)-->
        <x-approval.textarea c="3" m="3" field="content_afternoon" label="工作內容(下午)" disabled="!isStart" required resize rows="7" />
        <!--請求協助事項-->
        <x-approval.textarea c="3" m="3" field="assistance" label="請求協助事項" disabled="!isStart" resize/>
        <!--附件-->
        <x-approval.files c="3" m="3" field="attachments" label="附件" acceptedFileTypes="image/*,application/pdf" :condition="$isStart" :file="$allData['mainData']['attachments'] ?? []" />
    </div>
</x-approval-form>
