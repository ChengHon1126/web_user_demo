<!DOCTYPE html>
<html lang="zh-TW">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: "Microsoft JhengHei", "PingFang TC", sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 8px 8px 0 0;
            text-align: center;
        }

        .content {
            background: #f9fafb;
            padding: 30px;
            border-radius: 0 0 8px 8px;
        }

        .date-badge {
            display: inline-block;
            background: white;
            color: #667eea;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: bold;
            margin-top: 10px;
        }

        .footer {
            text-align: center;
            color: #6b7280;
            font-size: 12px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
        }
    </style>
</head>

<body>
    <div class="header">
        <h1 style="margin: 0; font-size: 24px;">📊 主管工作日誌報告</h1>
        <div class="date-badge">{{ $date }}</div>
    </div>

    <div class="content">
        <p>您好,</p>

        <p>附件為 <strong>{{ $date }}</strong> 的主管工作日誌彙整報告，請查收，謝謝。</p>

        <p style="color: #6b7280; font-size: 14px;">
            ℹ️ 本郵件由系統自動發送,請勿直接回覆。
        </p>
    </div>

    <div class="footer">
        <p>© {{ date('Y') }} Corporation<br>
            Warehouse Management System v2</p>
    </div>
</body>

</html>
