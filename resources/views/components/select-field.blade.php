@props(['field', 'disabled' => false, 'class' => '', 'text' => '無權限'])

<div class="wgp2 group-multi {{ $class }}">
    <select class="tomselect txt tsm" 
        @disabled($disabled)
        x-model="d.{{ $field }}">
        {{ $slot }}
    </select>
    @if(!$disabled)
    <button type="button" class="btn" 
        :class="btnClass('{{ $field }}')"
        @click="submitSingle('{{ $field }}')"
        x-text="btnText('{{ $field }}')"></button>
    @else
    <div class="whitespace-nowrap g-rtxt">{{ $text }}</div>
    @endif
</div>