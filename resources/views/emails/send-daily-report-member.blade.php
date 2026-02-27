<!DOCTYPE html>
<html lang="zh-Hant">

<head>
    <meta charset="UTF-8">
    <title>
        @if ($datas === 'error')
            人員定位異常通知 - 寄送失敗
        @else
            人員定位異常通知
        @endif
    </title>
</head>

<body
    style="font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; font-size:14px; color:#333; margin:0; padding:20px;">

    <h3 style="color: #cc0000; margin-bottom: 10px;">人員定位異常通知</h3>

    @if ($datas === 'error')
        <p style="margin-top: 20px;">報表寄送失敗，請檢查程式</p>
        <p>謝謝</p>
    @else
        <p style="margin-bottom: 20px;">異常定義:</p>
        <p style="margin-bottom: 20px;">1. 08:30 - 12:00 沒有定位記錄。</p>
        <p style="margin-bottom: 20px;">2. 13:00 - 17:30 沒有定位記錄。</p>
        <p style="margin-bottom: 20px;">以下為定位異常之人員資料：</p>

        <table style="border-collapse: collapse; width: 100%; margin-top: 20px;">
            <thead style="background-color: #f5f5f5;">
                <tr>
                    <th style="border: 1px solid #ccc; padding: 8px 10px; text-align:center;">#</th>
                    <th style="border: 1px solid #ccc; padding: 8px 10px; text-align:center;">帳號</th>
                    <th style="border: 1px solid #ccc; padding: 8px 10px; text-align:center;">姓名</th>
                    <th style="border: 1px solid #ccc; padding: 8px 10px; text-align:center;">部門</th>
                    <th style="border: 1px solid #ccc; padding: 8px 10px; text-align:center;">上午定位</th>
                    <th style="border: 1px solid #ccc; padding: 8px 10px; text-align:center;">下午定位</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($datas as $index => $data)
                    <tr style="background-color: {{ $index % 2 === 1 ? '#f9f9f9' : '#ffffff' }};">
                        <td style="border: 1px solid #ccc; padding: 8px 10px; text-align:center;">{{ $index + 1 }}
                        </td>
                        <td style="border: 1px solid #ccc; padding: 8px 10px; text-align:center;">
                            {{ $data['account_id'] }}</td>
                        <td style="border: 1px solid #ccc; padding: 8px 10px; text-align:center;">{{ $data['name'] }}
                        </td>
                        <td style="border: 1px solid #ccc; padding: 8px 10px; text-align:center;">
                            {{ $data['depart_name'] ?? '-' }}</td>
                        <td style="border: 1px solid #ccc; padding: 8px 10px; text-align:center;">
                            {{ \Carbon\Carbon::parse($data['searchDate'])->format('n/j') }}
                            @switch($data['hasMorning'])
                                @case(1)
                                    ✔️
                                @break

                                @case(2)
                                    請假
                                @break

                                @default
                                    ❌
                            @endswitch
                        </td>
                        <td style="border: 1px solid #ccc; padding: 8px 10px; text-align:center;">
                            {{ \Carbon\Carbon::parse($data['searchDate'])->format('n/j') }}
                            @switch($data['hasAfternoon'])
                                @case(1)
                                    ✔️
                                @break

                                @case(2)
                                    請假
                                @break

                                @default
                                    ❌
                            @endswitch
                        </td>

                    </tr>
                @endforeach
            </tbody>
        </table>

        <p style="margin-top: 20px;">請儘速確認人員是否正常使用定位裝置，或是否未打開 APP。</p>
        <p>謝謝</p>
    @endif

</body>

</html>
