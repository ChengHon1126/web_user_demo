@props(['field', 'disabled' => false, 'class' => '', 'text' => '無權限'])

@if($disabled)
<div class="wgp2 group-multi {{ $class }}">
    <input type="text" class="input input-gray !text-[#aaa]" value="檔案上傳" disabled />
    <a x-show="data.{{ $field }}"
        x-bind:href="data.{{ $field }}"
        target="_blank" class="download purple3 mr-2" download>
        <i class="fa-solid fa-download"></i>
    </a>
    <div class="whitespace-nowrap g-rtxt">{{ $text }}</div>
</div>
@else
<div class="wgp2 {{ $class }}">
    <input type="file" class="file-input file:[color:#777] file:font-medium"
        @change="handleFileChange($event, '{{ $field }}')" />
    <a x-show="data.{{ $field }}"
        x-bind:href="data.{{ $field }}"
        target="_blank" class="download purple3" download>
        <i class="fa-solid fa-download"></i>
    </a>
    <button type="button" class="btn"`
        :class="fileBtnClass('{{ $field }}')"
        @click="submitSingle('{{ $field }}', $event)"
        x-text="btnText('{{ $field }}')">
    </button>
</div>
@endif