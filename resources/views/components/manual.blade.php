<div class="manual-container space-y-4">
    @foreach($images as $image)
        <img src="{{ asset('images/' . $image) }}" alt="使用說明圖" class="mx-auto">
    @endforeach
</div>
