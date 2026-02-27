<!-- resources/views/emails/employee-import-notification.blade.php -->
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>人事月報匯入通知</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .success {
            border-left: 4px solid #28a745;
        }

        .failure {
            border-left: 4px solid #dc3545;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }

        .info-table th,
        .info-table td {
            padding: 8px 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .info-table th {
            background-color: #f8f9fa;
        }

        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            font-size: 12px;
            color: #666;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header {{ $data['type'] === 'success' ? 'success' : 'failure' }}">
            <h2>
                @if ($data['type'] === 'success')
                    ✅ 人事月報資料匯入成功
                @else
                    ❌ 人事月報資料匯入失敗
                @endif
            </h2>
        </div>

        <table class="info-table">
            <tr>
                <th>執行時間</th>
                <td>{{ $data['executed_at'] }}</td>
            </tr>
            <tr>
                <th>年月</th>
                <td>{{ $data['year'] }}-{{ str_pad($data['month'], 2, '0', STR_PAD_LEFT) }}</td>
            </tr>

            @if ($data['type'] === 'success')
                <tr>
                    <th>匯入部門數</th>
                    <td>{{ $data['saved_count'] }} 個部門</td>
                </tr>
                <tr>
                    <th>刪除舊資料</th>
                    <td>{{ $data['deleted_count'] }} 筆</td>
                </tr>
                <tr>
                    <th>執行時間</th>
                    <td>{{ $data['execution_time'] }} 秒</td>
                </tr>
            @else
                <tr>
                    <th>錯誤訊息</th>
                    <td style="color: #dc3545;">{{ $data['error_message'] }}</td>
                </tr>
            @endif
        </table>

        @if ($data['type'] === 'success')
            <p>✅ 人事月報資料已成功匯入資料庫，您可以透過前端系統查看最新資料。</p>
        @else
            <p>❌ 人事月報資料匯入過程中發生錯誤，請檢查系統日誌並聯繫技術人員處理。</p>
        @endif

        <div class="footer">
            <p>此郵件由系統自動發送，請勿回覆。</p>
            <p>如有問題請聯繫系統管理員。</p>
        </div>
    </div>
</body>

</html>
