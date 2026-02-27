@props([
    'w'                 => true,
    'field',
    'label'             => '',
    'Xlabel'            => null,
    'name'              => null,
    'withName'          => true,
    'placeholder'       => '',
    'readonly'          => null,    // Alpine.js 條件或 boolean
    'disabled'          => null,    // Alpine.js 條件或 boolean
    'c'                 => '6',
    'm'                 => '2',
    'class'             => '',
    'xClass'            => null,
    'ref'               => null,
    'required'          => false,
    'xShow'             => null,
    'row'               => 'mainData',
    'Xname'             => null,
    'type'              => 'text',
    'min'               => 0,
])

@php
    $isDynamicReadonly = is_string($readonly) && !in_array($readonly, ['true', 'false', '1', '0']);
    $isDynamicDisabled = is_string($disabled) && !in_array($disabled, ['true', 'false', '1', '0']);

    $isStaticReadonly = $readonly === true || $readonly === 'true';
    $isStaticDisabled = $disabled === true || $disabled === 'true';

    $finalName = $name ?? $field;
    $hasDynamic = $isDynamicReadonly || $isDynamicDisabled;
    $hasDisabled = $isStaticDisabled || $isDynamicDisabled;
@endphp


@if($w)
<div class="col-span-{{ $c }} md:col-span-{{ $m }}" @if($xShow) x-show="{{ $xShow }}" @endif>
    @if($label || $Xlabel)
    <label class="label" x-ref="{{ $ref }}_label"
        @if($Xlabel)
            x-html="{{ $Xlabel }} + (@if($required) ' <span class=&quot;red&quot;>*</span>' @else '' @endif)"
        @endif
    >{{ $label }}@if($required)<span class="red">*</span>@endif</label>
    @endif
@endif
    <input
        type="{{ $type }}"
        x-model="{{ $row }}.{{ $field }}"
        :class="['input w-full','{{ $class }}',{{ $xClass ?? 'null' }},
            ({{ $isStaticReadonly ? 'true' : ($isDynamicReadonly ? $readonly : 'false') }}
            || {{ $isStaticDisabled ? 'true' : ($isDynamicDisabled ? $disabled : 'false') }})
                ? 'input-gray3': ''
        ]"
        @if($ref)
            x-ref="{{ $ref }}"
        @endif

        @if($withName)
            @if($Xname)
                :name="{{ $Xname }}"
            @else
                name="{{ $finalName }}"
            @endif 
        @endif

        @if($placeholder)
            placeholder="{{ $placeholder }}"
        @endif

        {{-- readonly 屬性 --}}
        @if($isStaticReadonly)
            readonly
        @elseif($isDynamicReadonly)
            :readonly="{{ $readonly }}"
        @endif

        {{-- disabled 屬性 --}}
        @if($isStaticDisabled && !$isStaticReadonly)
            disabled
        @elseif($isDynamicDisabled)
            :disabled="{{ $disabled }}"
        @endif
        @if($type === 'number')
            min="{{ $min }}"
        @endif
    />
@if($w)
</div>
@endif
