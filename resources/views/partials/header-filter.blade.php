@if(in_array('header', $filter))
<div>
    <label class="swap swap-rotate tooltip tooltip-bottom w-full h-full hblue" data-tip="快速篩選">
        <input type="checkbox" x-ref="headerFilterCheckbox" @change="toggleHeaderFilter()" />
        <i class="fa-solid fa-bolt-lightning active swap-on" data-tip="快速篩選"></i>
        <i class="fa-solid fa-bolt-lightning gray swap-off" data-tip="關閉快速篩選"></i>
    </label>
</div>
@endif