<!DOCTYPE html>
<html>

<head>
    <title>QC檢查-責任單位【缺失回覆】超過四天未處理</title>
</head>

<body>
    <h1>QC檢查-責任單位【缺失回覆】超過四天未處理</h1>

    <table border="1" cellpadding="10" cellspacing="0">
        <thead>
            <tr>
                <th>序號</th>
                <th>網址</th>
                <th>當前處理人</th>
                <th>開始時間</th>

            </tr>
        </thead>
        <tbody>
            @php
            $i = 1;
            @endphp
            @foreach ($notices as $notice)
            <tr>
                <td>{{ $i++ }}</td>
                <td><a href="{{ $notice['url'] }}">連結</a></td>
                <td>{{ $notice['node_user_name'] }}</td>
                <td>{{ $notice['targetDate'] }}</td>
            </tr>
            @endforeach
            @if (count($notices) == 0)
            <tr>
                <td colspan="4">無資料</td>
            </tr>
            @endif
        </tbody>
    </table>
</body>

</html>