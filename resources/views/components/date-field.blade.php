@props([
    'field',
    'disabled'  => false, 
    'class'     => '', 
    'text'  => '無權限',
    'inputClass' => 'datepicker',
    'placeholder' => '請選擇日期',
])

@if($disabled)
<x-read-field :field="$field" class="{{ $class }}" text="{{ $text }}" />
@else
<div class="wgp2 {{ $class }}">
    <input type="text" class="input txt {{ $inputClass }}"
        x-model="d.{{ $field }}" placeholder="{{ $placeholder }}" />
    <div class="clearDate download" x-show="d.{{ $field }}"
        @click="d.{{ $field }}=''" title="清除日期"><i
            class="fa-solid fa-xmark ft16 pt-1"></i></div>
    <button type="button" class="btn"
        :class="btnClass('{{ $field }}', true)"
        @click="submitSingle('{{ $field }}',$event)"
        x-text="btnText('{{ $field }}')"></button>
</div>
@endif