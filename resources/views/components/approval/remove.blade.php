@props([
    'c'         => false,
    'm'         => false,
    'Xclick'    => 'removeDetail(idx)',
])
<div class="col-span-{{ $c }} md:col-span-{{ $m }}">
    <label class="label">　</label>
    <div class="flex items-center h-[36px] ">
        <i class="fa-solid fa-circle-xmark ft20 cursor-pointer text-[#e74c3c]"
        @click="{{ $Xclick }}"></i>
    </div>
</div>