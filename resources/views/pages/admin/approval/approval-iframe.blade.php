<x-iframe-layout :title="$title??''">
    <div>
        @if($requests->isEmpty())
            <div class="p-4 text-center opacity-50">目前沒有待審核的文件</div>
        @else
        <ul class="list overflow-y-auto max-h-[282px] lg:max-h-none">
            @foreach($requests as $item)
                <a class="list-row px-0 py-2 gap-2" href="{{ $item->url }}" target="_blank">
                    <div class="ft26 opacity-50 w-[75px] flex items-center tabular-nums">{{ $item->start_date }}</div>
                    <div class="list-col-grow">
                        <div class="ft14 font-semibold opacity-70">
                            <span>{{ $item->name }}</span>
                            <small>{{ $item->dept_name }}</small>
                        </div>
                        <div class="ft14 font-semibold opacity-60">{{ $item->doc_subject }}</div>
                    </div>
                </a>
            @endforeach
        </ul>
        @endif
    </div>
</x-iframe-layout>