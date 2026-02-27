@if(!isset($header) || $header)
<x-app-layout :title="$title??''">
    <div class="iframe-container">
        <div class="loading-overlay" id="loadingOverlay">
            <div class="spinner"></div>
            <div>舊OA載入中請耐心等待...</div>
        </div>
        <iframe 
            id="myIframe" 
            src="{{ $page ?? '' }}" 
            onload="document.getElementById('loadingOverlay').style.display = 'none'" 
            class="w-full h-[calc(100vh-50px)] border-0">
        </iframe>
    </div>
    <style>
    .iframe-container {
        position: relative;
        width: 100%;
        height: 100%;
        min-height: 500px;
    }
    .loading-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.9);
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        z-index: 99;
    }
    .spinner {
        border: 4px solid #f3f3f3;
        border-top: 4px solid #3498db;
        border-radius: 50%;
        width: 40px;
        height: 40px;
        animation: spin 2s linear infinite;
    }
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    </style>
</x-app-layout>
@else
<x-iframe-layout :title="$title??''">
    <div class="iframe-container">
        <div class="loading-overlay" id="loadingOverlay">
            <div class="spinner"></div>
            <div>載入中...</div>
        </div>
        
        <iframe 
            id="myIframe" 
            src="{{ $page ?? '' }}" 
            onload="document.getElementById('loadingOverlay').style.display = 'none'" 
            class="w-full h-[calc(100vh-50px)] border-0">
        </iframe>
    </div>

    <style>
    .iframe-container {
        position: relative;
        width: 100%;
        height: 500px;
    }

    .loading-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.9);
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        z-index: 999;
    }

    .spinner {
        border: 4px solid #f3f3f3;
        border-top: 4px solid #3498db;
        border-radius: 50%;
        width: 40px;
        height: 40px;
        animation: spin 2s linear infinite;
    }

    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    </style>

    
    
</x-iframe-layout>
@endif

