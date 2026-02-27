@props([
    'field',
    'label'     => '',
    'name'      => null,
    'readonly'  => null,
    'disabled'  => null,
    'c'         => '6',
    'm'         => '2',
    'rows'      => 3,
    'required'  => false,
    'idname'    => 'content',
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
    <div class="quill-wrapper">
        <div class="quilleditor" 
            data-target="{{ $idname }}"
            data-readonly="{{ $isStaticReadonly ? 'true' : 'false' }}"
            data-disabled="{{ $isStaticDisabled ? 'true' : 'false' }}"
        >
        </div>
        <input type="hidden" name="{{ $finalName }}" id="{{ $idname }}" x-model="mainData.{{ $field }}">
    </div>
</div>
