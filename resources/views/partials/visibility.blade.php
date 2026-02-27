@if(in_array('visibility', $filter))
<div>
    <div class=" hblue tooltip tooltip-bottom" data-tip="設定顯示的欄位" @click="openVisibility()">
        <i class="fa-solid fa-list-check"></i>
    </div>
</div>
@endif