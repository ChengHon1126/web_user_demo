@props([
    'c'         => '12',     // col-span 全尺寸
    'm'         => '12',     // md:col-span 中等尺寸
    'label'     => null,
    'src'       => null,
    'disabled'  => false,
])
<div class="col-span-{{ $c }} md:col-span-{{ $m }}">
    @if($label)
    <label class="label">{{ $label }}</label>
    @endif
    <iframe 
        src="{{ $src.'?approvalIframe=1' ?? '' }}" 
        class="aiframe w-full border border-gray-300 rounded-lg {{ $disabled ? 'pointer-events-none' : '' }}"
    ></iframe>
</div>