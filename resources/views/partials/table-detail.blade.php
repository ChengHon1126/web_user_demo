<div x-data="{{ $detail ?? 'detail()' }}" class="overflow-hidden w-full">
    <div class="flex justify-between mb-4">
        <h2 class="text-lg font-semibold" @click.stop="toggleHeaderFilter('detailTable')">{!! $title ?? '' !!}</h2>
    </div>
    <div x-ref="detailTable" class="overflow-auto nsort max-h-[75dvh]"></div>
</div>
<script>
    window.$detailId = '{{ $detailId ?? '' }}';
    window.$detailData = @json($detailData ?? []);
</script>
