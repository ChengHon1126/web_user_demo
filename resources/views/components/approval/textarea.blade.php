@props([
    'field',
    'label'     => '',
    'name'      => null,
    'readonly'  => null,
    'disabled'  => null,
    'c'         => '6',
    'm'         => '2',
    'class'     => '',
    'height'    => '163px', // 高度
    'resize'    => false,   // 自動調整高度
    'rows'      => 3,
    'required'          => false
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


<div class="col-span-{{ $c }} md:col-span-{{ $m }}">
    <label class="label">{{ $label }}@if($required)<span class="red">*</span>@endif</label>
    <textarea
        x-model="mainData.{{ $field }}"
        @if(!$hasDynamic)
            {{-- 靜態情境: 固定 class --}}
            class="input w-full py-2 resize-none whitespace-pre-wrap break-words {{ ($isStaticReadonly || $isStaticDisabled) ? 'input-gray3' : '' }} {{ $class }}"
        @else
            {{-- 動態情境: Alpine.js 動態 class --}}
            :class="'input w-full py-2 resize-none whitespace-pre-wrap break-words {{ $class }} ' + ({{ $isStaticReadonly ? 'true' : ($isDynamicReadonly ? $readonly : 'false') }} || {{ $isStaticDisabled ? 'true' : ($isDynamicDisabled ? $disabled : 'false') }} ? 'input-gray3' : '')"
        @endif
        name="{{ $finalName }}"
        style="height: {{ $height }};"

        @if($resize)
            x-init="resize($el)"
            @input="resize($el)"
            x-effect="mainData.{{ $field }} && resize($el)"
        @endif
        rows="{{ $rows }}"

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
    ></textarea>
</div>
