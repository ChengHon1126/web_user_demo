@props([
    'c' => '6',
    'm' => '2',
    'field',
    'label',
    'options' => [],
    'disabled' => false,
    'required' => false,
])
@php
    $isDynamicDisabled = is_string($disabled) && !in_array($disabled, ['true', 'false', '1', '0']);
    $isStaticDisabled = $disabled === true || $disabled === 'true';
@endphp
<div class="col-span-{{ $c }} md:col-span-{{ $m }}">
    <label class="label">{{ $label }}@if($required)<span class="red">*</span>@endif</label>
    <div class="flex flex-wrap w-full gap-2 h-[36px] items-center">
        @foreach($options as $option)
            <label class="checkbox-wrapper flex-wrap">
                <input type="checkbox" name="{{ $field }}[]"
                    x-model="mainData.{{ $field }}"
                    value="{{ $option['value'] }}"
                    @if($isStaticDisabled)
                        disabled
                    @elseif($isDynamicDisabled)
                        :disabled="{{ $disabled }}"
                    @endif
                />
                <span class="text-sm">{{ $option['text'] }}</span>
            </label>
        @endforeach
    </div>
</div>