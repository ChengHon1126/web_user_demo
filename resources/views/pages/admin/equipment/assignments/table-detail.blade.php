<div x-data="{{ $detail ?? 'detail' }}" class="overflow-hidden w-full">
    <div class="flex items-center justify-between gap-2 mb-2 mt-4">
        <h2 class="text-lg font-semibold" @click.stop="toggleHeaderFilter('detailTable')">{!! $title ?? '' !!}</h2>
        @if($isAvailable)
        <button type="button" class="btn btn-sm btn-primary rounded-full" @click="assign">領用</button>
        @endif
    </div>
    <div x-ref="detailTable" class="overflow-auto max-h-[75dvh]"></div>
</div>
<script>
    window.$detailId = '{{ $detailId ?? '' }}';
    window.$detailData = @json($detailData ?? []);
</script>
