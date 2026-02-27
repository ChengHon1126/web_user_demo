@props(['field', 'disabled' => false, 'class' => '', 'text' => '無權限'])

@if($disabled)
<x-read-field :field="$field" class="{{ $class }}" text="{{ $text }}" />
@else
<div class="wgp2 {{ $class }}">
    <textarea class="input txt w-full py-2 pb-1 resize-none whitespace-pre-wrap break-words" x-model="d.{{ $field }}" rows="1" x-init="resize($el)" @input="resize($el)" x-intersect="$nextTick(() => resize($el))" x-effect="$nextTick(() => resize($el))"></textarea>
    <button type="button" class="btn btn-green2"
        :class="btnClass('{{ $field }}', true)"
        @click="submitSingle('{{ $field }}', $event)">儲存</button>
</div>
@endif