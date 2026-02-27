@props([
    'prefiex' => '',
    'type' => 'list',
    'title' => '標題',
    'manual' => [],
    'subtitle' => '',
    'filter' => [],
    'height' => '50',
    'create' => '',
    'search' => true,
    'num' => true,
    'date' => false,
    'dateOption' => false,
    'dataType'=> false,
    'align' => 'justify-between',
])
<div class="toolbar h-[{{ $height }}px]">
    <div class="toolbar-inner !{{ $align }}">
        <h1 x-ref="title">{!! $title ?? '' !!}
            @if($manual)
                <span class="xblue cursor-pointer" title="頁面說明" @click="showManual({{ json_encode($manual) }})"><i class="fa-solid fa-circle-info"></i></span>
            @endif
            @if($subtitle)
                <small>({{ $subtitle }})</small>
            @endif
        </h1>
        <div class="tool-right">
            {{ $slot }}
            <div x-show="showLoading" class="w-4 h-4 border-2 border-gray border-t-transparent rounded-full animate-spin spinners"></div>

            @if($type == 'list' || $type == '')
                @if($dataType)
                <div class="join rounded-full" x-ref="dataType">
                    @foreach($dataType as $key => $val)
                    <input type="radio" name="type-btns" class="btn btn-md theme-controller join-item ft13 px-3" aria-label="{{ $val }}" value="{{ $key }}" @change="changeDataType()" x-model="dataType" />
                    @endforeach
                </div>
                @endif
                @include('partials.date-filter')
                <div class="filters">
                    @include('partials.visibility')
                    @include('partials.advance-filter')
                    @include('partials.header-filter')
                    @include('partials.expand-tree')
                    @include('partials.download-excel')
                    @include('partials.zoom')
                    @include('partials.refresh')
                </div>
                @include('partials.search-input')
                @include('partials.table-num')
                @include('partials.page-manager')
                @if($create)
                <button type="button" class="btn btn-sm btn-primary rounded-full" @click="addModal()">{{ $create }}</button>
                @endif
            @endif

            @if($type == 'report')
                @include('partials.date-filter')
                <div class="filters">
                    @include('partials.download-excel')
                    @include('partials.zoom')
                    @include('partials.refresh')
                </div>
                @include('partials.page-manager')
            @endif
        </div>
    </div>
</div>
