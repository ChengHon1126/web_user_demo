@props([
    'field',                // Alpine.js 綁定的欄位名稱
    'label'     => '',      // 標籤文字
    'name'      => null,
    'disabled'  => false,   // 是否禁用
    'readonly'  => false,   // 是否唯讀
    'disabledCondition' => null,
    'c'         => '6',     // col-span 全尺寸
    'm'         => '2',     // md:col-span 中等尺寸
    'class'     => ''
])
<div class="col-span-{{ $c }} md:col-span-{{ $m }}">
    <label class="label">{{ $label }}</label>
    <input 
        class="input w-full {{ ($readonly || $disabled) ? 'input-gray3' : '' }} {{ $class }}" 
        x-model="mainData.{{ $field }}"
        @if($name)
            name="{{ $name }}"
        @endif
        {{ $readonly ? 'readonly' : '' }}
        @if($disabledCondition)
            :disabled="{{ $disabledCondition }}"
        @else
            {{ $disabled ? 'disabled' : '' }}
        @endif
    />
</div>