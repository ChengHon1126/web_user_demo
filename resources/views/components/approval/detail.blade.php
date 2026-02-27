@props([
    'c' => false,
    'm' => false,
    'label' => null,
    'required' => false,
])
@if ($c && $m)
<div class="col-span-{{ $c }} md:col-span-{{ $m }} gap-2">
@endif
    @if ($label)
    <label class="label">{{ $label }}@if($required)<span class="red">*</span>@endif</label>
    @endif
    <div class="flex flex-col gap-2 border border-gray-300 rounded-lg p-2 bg-[#F1F1F1]">
        {{ $slot }}
    </div>
@if ($c && $m)
</div>
@endif