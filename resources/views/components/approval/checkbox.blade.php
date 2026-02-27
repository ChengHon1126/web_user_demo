@props([
    'field',
    'text'             => '',
    'value'            => 1,
    'disabled'         => false,
])
@php
    $isDynamicDisabled = is_string($disabled) && !in_array($disabled, ['true', 'false', '1', '0']);
    $isStaticDisabled = $disabled === true || $disabled === 'true';
@endphp
<label class="checkbox-wrapper flex-wrap">
    <input type="checkbox" name="{{ $field }}"
        x-model="mainData.{{ $field }}"
        value="{{ $value }}" 

        {{-- disabled 屬性 --}}
        @if($isStaticDisabled )
            disabled
        @elseif($isDynamicDisabled)
            :disabled="{{ $disabled }}"
        @endif
     />
    <span class="text-sm">{{ $text }}</span>
</label>