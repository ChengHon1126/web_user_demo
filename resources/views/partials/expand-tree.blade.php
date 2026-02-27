@if(in_array('expand', $filter))
<div>
    <label class="swap swap-rotate">
        <input type="checkbox" x-ref="expand" @change="toggleAll()" />
        <i class="fa-solid fa-up-right-and-down-left-from-center active swap-on"></i>
        <i class="fa-solid fa-up-right-and-down-left-from-center gray swap-off"></i>
    </label>
</div>
@endif