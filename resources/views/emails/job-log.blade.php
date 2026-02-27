<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>{{ $subject }}</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.5; color: #333; }
        h2 { color: #2c3e50; }
        .log { margin-top: 15px; padding: 10px; border: 1px solid #ccc; background: #f9f9f9; }
        .success { color: green; font-weight: bold; }
        .failed { color: red; font-weight: bold; }
    </style>
</head>
<body>
    <h2>{{ $subject }}</h2>

    {{-- 使用傳入的 status，如果沒傳才依 data 判斷 --}}
    @php
        $status = $status ?? (is_array($data) && !empty($data) ? 'success' : 'failed');
    @endphp

    <p>執行時間：{{ \Carbon\Carbon::now()->format('Y-m-d H:i:s') }}</p>
    <p>狀態：
        @if($status === 'success')
            <span class="success">成功</span>
        @else
            <span class="failed">失敗</span>
        @endif
    </p>

    {{-- 顯示內容 --}}
    @if(is_array($data) && !empty($data))
        <div class="log">
            <strong>紀錄內容：</strong>
            <ul>
                @foreach($data as $msg)
                    <li>{{ $msg }}</li>
                @endforeach
            </ul>
        </div>
    @else
        <div class="log">
            <strong>訊息：</strong>
            <p>{{ $data }}</p>
        </div>
    @endif

</body>
</html>
