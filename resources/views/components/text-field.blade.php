@props(['field', 'disabled' => false, 'class' => '', 'text' => '無權限'])

@if($disabled)
<x-read-field :field="$field" class="{{ $class }}" text="{{ $text }}" />
@else
<div class="wgp2 {{ $class }}">
    <input type="text" class="input txt" x-model="d.{{ $field }}" />
    <button type="button" class="btn btn-green2"
        :class="btnClass('{{ $field }}', true)"
        @click="submitSingle('{{ $field }}', $event)">儲存</button>
</div>
@endif