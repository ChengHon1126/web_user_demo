<div x-show="showAdvanceFilter" class="filter fixed right-0 top-0 w-100 h-full bg-white shadow-lg z-50 p-4" style="display:none;">
    <button class="btn btn-sm btn-circle btn-ghost absolute right-2 top-2" @click="toggleAdvanceFilter()">✕</button>
    <div class="filter-header">
        <h2 class="text-lg font-bold mb-4">進階篩選</h2>
    </div>
    <div class="filter-body">
        {{ $slot }}
    </div>
    <div class="filter-footer">
        <button type="button" class="btn btn-accent flex-1" @click="searchAdvance()">搜尋</button>
    </div>
</div>