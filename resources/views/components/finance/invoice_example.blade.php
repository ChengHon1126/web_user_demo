{{-- 靜態發票範例 --}}
<div class="p-4 space-y-4 max-h-[80vh] overflow-y-auto">
    <h3 class="text-lg font-bold">發票範例</h3>
    {{-- 21.三聯式手開發票 --}}
    <div class="border rounded-md p-3">
        <div class="font-semibold mb-2">21.三聯式手開發票</div>
        <div class="grid grid-cols-1">
            <div class="flex flex-col items-center gap-1">
                <img src="{{ asset('images/finance/Invoice21.jpg') }}"
                     alt="Invoice21.jpg"
                     class="rounded border max-h-96 object-contain w-full bg-white">
                <span class="text-[11px] break-all sr-only">Invoice21.jpg</span>
            </div>
        </div>
    </div>

    {{-- 22.二聯式收銀機發票 --}}
    <div class="border rounded-md p-3">
        <div class="font-semibold mb-2">22.二聯式收銀機發票</div>
        <div class="grid grid-cols-2 gap-3">
            @foreach(['Invoice22.jpg','Invoice22-2.jpg','Invoice22-3.jpg','Invoice22-4.jpg','Invoice22-5.jpg','Invoice22-6.jpg'] as $img)
                <div class="flex flex-col items-center gap-1">
                    <img src="{{ asset('images/finance/' . $img) }}"
                         alt="{{ $img }}"
                         class="rounded border max-h-96 object-contain w-full bg-white">
                    <span class="text-[11px] break-all sr-only">{{ $img }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- 25.一般電子發票 --}}
    <div class="border rounded-md p-3">
        <div class="font-semibold mb-2">25.一般電子發票</div>
        <div class="grid grid-cols-2 gap-3">
            @foreach(['Invoice25-1.jpg','invoice25-6.jpg','Invoice25-4.jpg','Invoice25-3.jpg'] as $img)
                <div class="flex flex-col items-center gap-1">
                    <img src="{{ asset('images/finance/' . $img) }}"
                         alt="{{ $img }}"
                         class="rounded border max-h-96 object-contain w-full bg-white">
                    <span class="text-[11px] break-all sr-only">{{ $img }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>
