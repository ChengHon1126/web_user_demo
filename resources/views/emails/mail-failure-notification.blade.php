<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, "Microsoft JhengHei", sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #dc2626; color: white; padding: 15px; border-radius: 5px; }
        .content { background-color: #f9fafb; padding: 20px; margin-top: 20px; border-radius: 5px; }
        .info-row { margin: 10px 0; padding: 8px; background-color: white; border-radius: 3px; }
        .info-row strong { color: #1f2937; }
        .error-box { background-color: #fee2e2; border-left: 4px solid #dc2626; padding: 15px; margin: 15px 0; border-radius: 3px; }
        .trace { background-color: #1f2937; color: #f3f4f6; padding: 15px; font-size: 12px; overflow-x: auto; border-radius: 3px; font-family: "Courier New", monospace; white-space: pre-wrap; word-break: break-all; }
        details { margin-top: 15px; }
        summary { cursor: pointer; color: #2563eb; padding: 10px; background-color: #eff6ff; border-radius: 3px; }
        summary:hover { background-color: #dbeafe; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h2>⚠️ {{ $job_name }} 排程執行失敗</h2>
    </div>

    <div class="content">
        <div class="info-row">
            <strong>排程名稱:</strong> {{ $job_name }}
        </div>
        <div class="info-row">
            <strong>主旨:</strong> {{ $subject ?? '' }}
        </div>
        <div class="info-row">
            <strong>目標:</strong> {{ $target ?? '' }}
        </div>
        <div class="info-row">
            <strong>失敗時間:</strong> {{ $error_time }}
        </div>

        <div class="error-box">
            <strong>錯誤訊息:</strong><br>
            {{ $error_message }}
        </div>

        <details>
            <summary>📋 詳細錯誤追蹤</summary>
            <pre class="trace">{{ $trace }}</pre>
        </details>
    </div>
</div>
</body>
</html>
