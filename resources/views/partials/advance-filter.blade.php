@if(in_array('advance', $filter))
<div>
    <label class="swap swap-rotate tooltip tooltip-bottom w-full h-full hblue" data-tip="進階篩選">
        <input type="checkbox" @change="toggleAdvanceFilter()" :checked="showAdvanceFilter" />
        <i class="fa-solid fa-filter active swap-on"></i>
        <i class="fa-solid fa-filter gray swap-off"></i>
    </label>
</div>
@endif