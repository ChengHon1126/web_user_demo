@props([
    'width' => '400',
])
@php
    $widthClass = 'w-['.$width.'px]';
@endphp
<div x-ref="modal" class="modal" role="dialog">
    <div class="modal-box watermark-bg max-w-[90vw]" style="width: {{ $width }}px">
        <h3 x-ref="title" class="text-lg pb-1.5"></h3>
        <button type="button" class="btn btn-sm btn-circle btn-ghost absolute right-2 top-2" @click="closeModal()">✕</button>
        <form method="dialog" @submit.prevent="submit">
            {{ $slot }}
            <div class="modal-action">
                <button type="submit" class="btn btn-accent flex-1" x-ref="btn">儲存</button>
            </div>
        </form>
    </div>
    <div class="modal-backdrop" @click="closeModal()"></div>
</div>