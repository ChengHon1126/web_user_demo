<!DOCTYPE html>
<html>
<head>
    <title>上個月沒有維護的記錄</title>
</head>
<body>
    <h1>上個月沒有維護的記錄</h1>

        <table border="1" cellpadding="10" cellspacing="0">
            <thead>
                <tr>
                    <th>保養計畫編號</th>
                    <th>合約號</th>
                    <th>作番編號</th>
                    <th>預計保養日</th>
                    <th>保養員</th>
                    <th>地址</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($schedules as $schedule)
                    <tr>
                        <td>{{ $schedule['id'] }}</td>
                        <td>{{ $schedule['contractno'] }}</td>
                        <td>{{ $schedule['facilityno'] }}</td>
                        <td>{{ $schedule['duedate'] }}</td>
                        <td>{{ $schedule['repairerid'] .  $schedule['name']  }}</td>
                        <td>{{ $schedule['address'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
</body>
</html>