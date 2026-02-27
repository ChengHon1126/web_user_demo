<div x-data="detail()" class="card-body gap-0 p-0">
    <!-- 標題區 -->
    <div class="flex items-start justify-between mb-4 gap-4">
        <div class="flex-1">
            <h2 class="text-2xl font-bold">{{ $announcement->title }}</h2>
        </div>
    </div>
    
    <!-- 資訊列 -->
    <div class="flex items-center gap-3 text-sm text-base-content/70 pb-4 border-b border-gray-300">
        @if($announcement->type)
            <span class="badge badge-outline {{$announcement->type->color}} text-white">{{ $announcement->type->type_name }}</span>
        @endif
        <span>{{ $announcement->created_at->format('Y-m-d H:i') }}</span>
        @if($announcement->creator)
            <span>發布者: {{ $announcement->creator->name }}</span>
        @endif
    </div>

    <!-- 內容 -->
    <div class="relative">
        <div class="absolute top-0 right-0 bottom-0 w-6 z-10 opacity-0" x-cloak></div>                    
        <div class="overflow-y-auto max-h-[75vh] md:max-h-[70vh] pr-2 flex flex-col gap-4 py-4">

            <!-- 內容區 (可捲動) -->
            @if($announcement->content)
                <div class="ql-snow">
                    <div class="flex-1 prose max-w-none prose-img:rounded-lg ql-editor !p-0 !m-0">{!! $announcement->content !!}</div>
                </div>
            @endif

            <!-- 附件區 -->
            @if($announcement->attachments && count($announcement->attachments) > 0)
                <div class="flex flex-col gap-4">
                    @foreach($announcement->attachments as $attachment)
                        @php
                            $ext = strtolower(pathinfo($attachment['name'], PATHINFO_EXTENSION));
                            $isPdf = $ext === 'pdf';
                            $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']);
                        @endphp

                        @if($isPdf)
                            {{-- PDF 預覽 (使用 PDF.js) --}}
                            <div class="border border-gray-300 rounded-lg overflow-hidden"
                                data-pdf-container
                                data-pdf-index="{{ $loop->index }}"
                                data-pdf-url="{{ $attachment['url'] }}">
                                <div class="bg-base-200 px-4 py-2 flex items-center justify-between">
                                    <span class="font-medium flex items-center gap-2">
                                        <!-- <svg class="w-5 h-5 text-error" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M4 18h12V6h-4V2H4v16zm-2 1V0h12l4 4v16H2v-1z"/>
                                        </svg> -->
                                        {{ $attachment['name'] }}
                                    </span>
                                    <a href="{{ $attachment['url'] }}" class="btn btn-sm btn-ghost gap-1">
                                        下載<i class="fa-solid fa-download"></i>
                                    </a>
                                </div>
                                {{-- PDF.js Canvas 容器 --}}
                                <div class="relative">
                                    <div class="pdf-canvas-container"></div>
                                </div>
                            </div>
                        @elseif($isImage)
                            {{-- 圖片預覽 --}}
                            <div class="border border-gray-300 rounded-lg overflow-hidden">
                                <div class="bg-base-200 px-4 py-2 flex items-center justify-between">
                                    <span class="font-medium flex items-center gap-2">
                                        <!-- <svg class="w-5 h-5 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                        </svg> -->
                                        {{ $attachment['name'] }}
                                    </span>
                                    <a href="{{ $attachment['url'] }}" class="btn btn-sm btn-ghost gap-1">
                                        下載<i class="fa-solid fa-download"></i>
                                    </a>
                                </div>
                                <img src="{{ $attachment['url'] }}" 
                                    alt="{{ $attachment['name'] }}"
                                    class="w-full cursor-pointer hover:opacity-90 transition"
                                    onclick="window.open(this.src, '_blank')">
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
