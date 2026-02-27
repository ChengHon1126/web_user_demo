@props([
    'field',
    'condition' => true,
    'label'     => null,
    'c'         => '6',
    'm'         => '2',
    'text'      => null,
    'file'      => null,
    'maxFiles'  => 10,
    'maxFileSize' => '10MB',
    'required'  => false,
    'acceptedFileTypes' => '',
])

@if($text)
<x-approval.title :text="$text" />
@endif
@if($label)
<div class="col-span-{{ $c }} md:col-span-{{ $m }}">
    <label class="label">{{ $label }}</label>
@else
<div>
@endif
    @if($condition)
    <!--附件上傳-->
    <div>
        <input type="file" 
            class="filepond" 
            name="{{ $field }}[]"
            data-filepond-required="{{ $required ? 'true' : 'false' }}"
            multiple
            data-accepted-file-types="{{ $acceptedFileTypes }}"
            data-max-files="{{ $maxFiles }}"
            data-max-file-size="{{ $maxFileSize }}"
            data-files='@json($file ?? [])' >
    </div>
    @else
    <!--現有附件列表-->
    <div x-show="mainData.{{ $field }}">
        <template x-if="mainData.{{ $field }} && mainData.{{ $field }}.length > 0">
            <div class="flex flex-col gap-2">
                <template x-for="(attachment, idx) in mainData.{{ $field }}" :key="idx">
                    <a :href="attachment.url" 
                    target="_blank" 
                    class="flex items-center gap-3 p-3 border border-gray-300 rounded-lg hover:bg-gray-50 hover:border-blue-400 transition-all group">
                        {{-- 檔案圖示 --}}
                        <div class="flex-shrink-0 w-10 h-10 flex items-center justify-center bg-blue-100 rounded-lg group-hover:bg-blue-200">
                            <i class="mime-icon" :class="attachment.type"></i>
                        </div>                        
                        {{-- 檔案資訊 --}}
                        <div class="flex-1 min-w-0">
                            <div class="font-medium text-gray-900 md:truncate" x-text="attachment.name"></div>
                            <div class="text-sm text-gray-500 ft13" x-text="attachment.size_formatted"></div>
                        </div>                        
                        {{-- 下載圖示 --}}
                        <div class="flex-shrink-0">
                            <i class="fa-solid fa-download text-gray-400 group-hover:text-blue-600"></i>
                        </div>
                    </a>
                </template>
            </div>
        </template>
        <template x-if="!mainData.{{ $field }} || mainData.{{ $field }}.length === 0">
            <div class="border border-gray-300 rounded-lg text-gray-400 text-center py-4">無檔案</div>
        </template>
    </div>
    @endif
</div>