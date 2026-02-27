@props([
    'w'                 => true,
    'field',                    
    'label'             => '',
    'Xlabel'            => null,
    'name'              => null,
    'Xname'             => null,    // 給 Alpine.js 使用的 name 屬性
    'withName'          => true,
    'placeholder'       => '',
    'readonly'          => null,    // Alpine.js 條件或 boolean
    'disabled'          => null,    // Alpine.js 條件或 boolean
    'c'                 => '6',
    'm'                 => '2',
    'class'             => '',
    'xClass'            => null,
    'tomselect'         => false,
    'alpine'            => 'mainData',
    'xChange'           => null,
    'required'          => false,
    'isColumnUser'      => false,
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
<div class="col-span-{{ $c }} md:col-span-{{ $m }}">
    <label class="label" x-ref="{{ $field }}_label"
        @if($Xlabel)
            x-html="{{ $Xlabel }} + (@if($required) ' <span class=&quot;red&quot;>*</span>' @else '' @endif)"
        @endif
    >{{ $label }}@if($required)<span class="red">*</span>@endif</label>
@endif
    <select  
        x-model="{{ $alpine }}.{{ $field }}"
        class="{{ $tomselect ? 'tomselect' : 'select input' }} w-full"
        x-ref="{{ $field }}"
        @if($xChange)
            @change="{{ $xChange }}"
        @elseif($isColumnUser)
            @change="specSelect('{{ $field }}')"
        @endif
        :class="[
            '{{ $class }}',
            {{ $xClass ?? 'null' }},
            ({{ $isStaticReadonly ? 'true' : ($isDynamicReadonly ? $readonly : 'false') }}
            || {{ $isStaticDisabled ? 'true' : ($isDynamicDisabled ? $disabled : 'false') }})
                ? 'input-gray3'
                : ''
        ]"
        
        @if($withName)
            @if($Xname)
                :name="{{ $Xname }}"
            @else
                name="{{ $finalName }}"
            @endif 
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

        >
        {{ $slot }}
    </select>

@if($w)
</div>
@endif