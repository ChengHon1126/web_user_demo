<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>批量列印</title>
    <style>
        body {
            margin: 0;
            padding: 20px;
            font-family: sans-serif;
        }

        .print-controls {
            position: fixed;
            top: 10px;
            right: 10px;
            z-index: 1000;
            background: white;
            padding: 10px;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .iframe-container {
            margin-bottom: 20px;
            border: 1px solid #ddd;
            border-radius: 5px;
            overflow: hidden;
        }

        .iframe-header {
            background: #f5f5f5;
            padding: 10px 15px;
            border-bottom: 1px solid #ddd;
            font-weight: bold;
        }

        iframe {
            width: 100%;
            border: none;
            min-height: 600px;
        }

        @media print {
            .print-controls {
                display: none;
            }

            body {
                margin: 0;
                padding: 0;
            }
        

            .iframe-container {
                border: none;
                margin: 0;
                padding: 0;
                page-break-inside: avoid;
                page-break-before: auto;
                position: relative;
            }

            .iframe-container:not(:first-child) {
                page-break-before: always;
            }

            .iframe-header {
                display: none;
            }

            iframe {
                 min-height: auto;
                height: auto;
            }
            }
        
    </style>
</head>
<body>
    <!-- 列印控制按鈕 -->
    <div class="print-controls no-print">
        <button onclick="printAll()" class="btn btn-primary">
            📄 列印全部 ({{ count($printContents) + count($wms_old_links) }} 張)
        </button>
        <button onclick="window.close()" class="btn btn-secondary">
            ✕ 關閉
        </button>
    </div>

    @foreach($printContents as $index => $content)
        <div class="iframe-container" id="container-{{ $index }}">
            <div class="iframe-header">
                {{ $index + 1 }}. {{ $content['subject'] }}
            </div>
            <iframe 
                id="iframe-{{ $index }}"
                data-uuid="{{ $content['uuid'] }}"
                src="/request/{{  $content['uuid'] }}?print=1"
                onload="adjustIframeHeight({{ $index }})"
            ></iframe>
        </div>
    @endforeach

    <!-- wms_old_links -->
       @foreach($wms_old_links as $index => $link)
        @if($link)
            <div class="iframe-container" id="old-link-container-{{ $index }}">
                <div class="iframe-header">
                    舊系統連結 {{ $index + 1 }}
                </div>
                <iframe 
                    id="old-link-iframe-{{ $index }}"
                    src="{{ $link }}"
                    scrolling="no"
                    frameborder="0"
                ></iframe>
            </div>
        @endif
    @endforeach

    <script>
        // 調整 iframe 高度以適應內容
        /* function adjustIframeHeight(index) {
            console.log('調整 iframe 高度:', index);
            const iframe = document.getElementById('iframe-' + index);
            try {
                const iframeDoc = iframe.contentDocument || iframe.contentWindow.document;
                console.log(iframeDoc.body);
                const height = iframeDoc.body.scrollHeight;
                iframe.style.height = height + 'px';
            } catch (e) {
                console.warn('無法調整 iframe 高度:', e);
                iframe.style.height = '800px'; // 預設高度
            }
        } */

        function adjustIframeHeight(index) {
            const iframe = document.getElementById('iframe-' + index);
            try {
                const iframeDoc = iframe.contentDocument || iframe.contentWindow.document;
                
                // 取得所有可能影響高度的元素
                const mainContent = iframeDoc.getElementById('form-content');
                const formTitle = iframeDoc.getElementById('form-title');
                
                if (mainContent) {
                    let totalHeight = 0;
                    
                    // 標題高度
                    if (formTitle) {
                        totalHeight += formTitle.offsetHeight;
                    }
                    
                    // 主內容高度
                    totalHeight += mainContent.scrollHeight;
                    
                    // 額外的 padding/margin (根據實際 CSS 調整)
                    const extraPadding = 40;
                    
                    iframe.style.height = (totalHeight + extraPadding) + 'px';
                    console.log(`iframe-${index} 高度已調整為: ${totalHeight + extraPadding}px`);
                } else {
                    // Fallback
                    iframe.style.height = iframeDoc.body.scrollHeight + 'px';
                }
            } catch (e) {
                console.warn('無法調整 iframe 高度:', e);
                iframe.style.height = '800px';
            }
        }

        

        // 列印所有內容
        function printAll() {
            // 方法 1: 直接列印整個頁面 (包含所有 iframe)
            window.print();
        }

        // 方法 2: 逐個列印每個 iframe (可選)
        function printEachIframe() {
            const iframes = document.querySelectorAll('iframe');
            iframes.forEach((iframe, index) => {
                setTimeout(() => {
                    try {
                        iframe.contentWindow.print();
                    } catch (e) {
                        console.error('列印 iframe 失敗:', e);
                    }
                }, index * 1000); // 延遲避免衝突
            });
        }

        // 等待所有 iframe 載入完成
        let loadedCount = 0;
        const totalCount = {{ count($printContents) }};

        // 接收來自 iframe 內頁面的高度訊息
        window.addEventListener('message', function(event) {
            console.log('收到 postMessage:', event.data);
            
            if (event.data.type === 'resize' && event.data.height) {
                // 找到對應的 iframe 並設定高度
                const iframes = document.querySelectorAll('iframe');
                let found = false;
                
                iframes.forEach(iframe => {
                    if (iframe.contentWindow === event.source) {
                        iframe.style.height = event.data.height + 'px';
                        console.log('✅ 成功設定 iframe 高度:', event.data.height + 'px', iframe.id);
                        found = true;
                    }
                });
                
                if (!found) {
                    console.warn('⚠️ 找不到對應的 iframe');
                }
            }
        });

        window.addEventListener('load', function() {
            document.querySelectorAll('iframe').forEach(iframe => {
                iframe.addEventListener('load', function() {
                    loadedCount++;
                    if (loadedCount === totalCount) {
                        console.log('所有申請單已載入完成');
                        // 可選:自動觸發列印
                        // setTimeout(() => window.print(), 500);
                    }
                });
            });
        });
    </script>
</body>
</html>