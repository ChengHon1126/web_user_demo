@props([
    'border' => false,  // 是否啟用邊框
    'fixhead' => true,  // 是否固定高度表頭
    'strip' => true,    // 是否啟用斑馬紋
    'hasfoot' => false, // 是否有表尾
    'ht2' => false,     // 是否啟用第二行表頭
    'lev2' => false,    // 是否啟用兩層表頭
    'nsort' => true,   // 是否隱藏排序icon
])
<div class="table-container">
    <div x-ref="table" class="{{ $border ? '' : 'nb' }} {{ $fixhead ? 'fixhead' : '' }} {{ $strip ? '' : 'nstrip' }} {{ $hasfoot ? 'hasfoot' : '' }} {{ $ht2 ? 'ht2' : '' }} {{ $lev2 ? 'lev2' : '' }} {{ $nsort ? 'nsort' : '' }}"></div>
</div>