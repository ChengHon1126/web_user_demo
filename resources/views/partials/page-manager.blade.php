
<div class="table-num page-manager tooltip tooltip-left" data-tip="頁面負責人：{{ $maintainerData['maintainer_name'] ?? '' }}({{ $maintainerData['maintainer_id'] ?? '' }})">
    <i class="fa-solid fa-user ft13"></i> <span x-ref="pageMaintainer">{{ $maintainerData['maintainer_name'] ?? '無' }}</span>
</div>