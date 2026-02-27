<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <style>
        @page {
            size: A4 landscape;
            margin: 0;}
        body {
            margin: 0;
            padding: 0;
            font-family: "Microsoft JhengHei", "PingFang TC", sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 210mm;
            width: 297mm;
        }
        .cover {
            text-align: center;
            color: white;
        }
        .title {
            font-size: 48pt;
            font-weight: bold;
            margin-bottom: 40px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        .date {
            font-size: 36pt;
            font-weight: bold;
            background: rgba(255,255,255,0.2);
            padding: 20px 60px;
            border-radius: 10px;
            margin: 40px 0;
        }
        .company {
            font-size: 24pt;
            margin-top: 60px;
            opacity: 0.9;
        }
        .generated {
            font-size: 14pt;
            margin-top: 40px;
            opacity: 0.8;
        }
    </style>
</head>
<body>
<div class="cover">
    <div class="title">📊 主管工作日誌報告</div>
    <div class="date">{{ $date }}</div>
    <div class="company">永佳捷股份有限公司</div>
    <div class="generated">報表產生時間: {{ $generatedAt }}</div>
</div>
</body>
</html>
