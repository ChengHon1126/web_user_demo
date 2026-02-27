@props([
    'text'      => null,
    'label'     => null,
    'c'         => '12',
    'm'         => '12',
    'border'    => false,
])
@if($text)
<x-approval.title :text="$text" />    
@endif
@if($label)
    <label class="label">{{ $label }}</label>
@endif
<div class="grid grid-cols-{{ $c }} md:grid-cols-{{ $m }} gap-2 {{ $border ? 'border border-gray-300' : '' }} rounded-lg p-2 bg-[#F1F1F1]">
    {{ $slot }}
</div>