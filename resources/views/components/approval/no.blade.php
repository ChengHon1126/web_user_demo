@props([
    'c' => '12',
    'm' => '12',
])
<div class="col-span-{{ $c }} md:col-span-{{ $m }}">
    <label class="label">　</label>
    <div class="flex items-center justify-center h-[36px] ">
        <span class="bg-[#888] text-white rounded-[5px] w-[20px] text-center ft12" x-text="idx + 1"></span>
    </div>
</div>