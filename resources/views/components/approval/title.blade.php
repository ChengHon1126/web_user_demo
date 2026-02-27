@props([
    'c' => false,
    'm' => false,
    'text' => null,
    'label' => null,
    'isBig' => true,
])
@if($c)
<div class="col-span-{{ $c }} md:col-span-{{ $m }}">
@endif
    <div class="flex items-end justify-between">
        @if($text)
        <span class="ft15 font-bold">{{ $text }}</span>
        @endif
        @if($label)
        <label class="label">{{ $label }}</label>
        @endif
        <div class="flex items-center gap-2">
        {{ $slot }}
        </div>
    </div>
@if($c)
</div>
@endif