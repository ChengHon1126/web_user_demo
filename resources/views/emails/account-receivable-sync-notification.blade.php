<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: 'Microsoft JhengHei', Arial, sans-serif; }
        .container { max-width: 800px; margin: 20px auto; padding: 20px; }
        .header { background-color: #4CAF50; color: white; padding: 15px; border-radius: 5px; }
        .summary { background-color: #f5f5f5; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .success { color: #4CAF50; font-weight: bold; }
        .failed { color: #f44336; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f2f2f2; }
        .status-success { color: #4CAF50; }
        .status-failed { color: #f44336; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h2>🔔 應收帳款同步執行通知</h2>
    </div>

    <div class="summary">
        <h3>📊 執行摘要</h3>
        <p><strong>執行時間:</strong> {{ $syncTime }}</p>
        <p><strong>總請求數:</strong> {{ $successCount + $failedCount }} 筆</p>
        <p class="success"><strong>成功:</strong> {{ $successCount }} 筆</p>
        <p class="failed"><strong>失敗:</strong> {{ $failedCount }} 筆</p>
    </div>

    <h3>📋 詳細執行記錄</h3>
    <table>
        <thead>
        <tr>
            <th>項目</th>
            <th>狀態</th>
            <th>耗時(秒)</th>
            <th>回應碼</th>
            <th>訊息</th>
        </tr>
        </thead>
        <tbody>
        @foreach($syncResults as $result)
            <tr>
                <td>{{ $result['label'] }}</td>
                <td class="{{ $result['success'] ? 'status-success' : 'status-failed' }}">
                    {{ $result['success'] ? '✓ 成功' : '✗ 失敗' }}
                </td>
                <td>{{ $result['duration'] ?? 'N/A' }}</td>
                <td>{{ $result['code'] ?? 'N/A' }}</td>
                <td>{{ $result['message'] ?? '' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div style="margin-top: 30px; padding: 15px; background-color: #fff3cd; border-radius: 5px;">
        <p><strong>⚠️ 注意事項:</strong></p>
        <ul>
            <li>此為系統自動發送的通知郵件</li>
            <li>如有失敗項目請檢查 Laravel 日誌</li>
            <li>詳細錯誤資訊請至系統後台查看</li>
        </ul>
    </div>
</div>
</body>
</html>
