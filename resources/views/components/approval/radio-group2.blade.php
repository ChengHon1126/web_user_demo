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
    <div class="flex w-full gap-2 h-full items-center">
        @foreach($options as $option)
            <label class="checkbox-wrapper flex-wrap flex-1 w-full">
                <input type="radio" name="{{ $field }}" class="peer hidden"
                    x-model="mainData.{{ $field }}"
                    value="{{ $option['value'] }}"
                    @if($isStaticDisabled)
                        disabled
                    @elseif($isDynamicDisabled)
                        :disabled="{{ $disabled }}"
                    @endif
                />
                <span class="w-full text-center text-sm h-[36px] flex items-center justify-center border border-gray-300 rounded-lg peer-checked:bg-primary peer-checked:text-white">{{ $option['text'] }}</span>
            </label>
        @endforeach
    </div>
</div>