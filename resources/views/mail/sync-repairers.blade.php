<body>
    <h2>{{ $subject }}</h2>

    @if (!empty($data) && is_array($data))
        @foreach ($data as $line)
            <p>{{ $line }}</p>
        @endforeach
    @else
        <p>沒有更新訊息</p>
    @endif

</body>
