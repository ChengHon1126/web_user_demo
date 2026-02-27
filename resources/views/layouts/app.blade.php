@php
    $isPrint = request()->has('print') && request()->get('print') == 1;
    $approvalIframe = request()->has('approvalIframe') && request()->get('approvalIframe') == 1;
    $isNewYearClass = auth()->user()->account_id == 'M0225';
@endphp
<!DOCTYPE html>
<html lang="zh-TW" data-theme="masada">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- <link rel="manifest" href="/manifest.json">
        <meta name="theme-color" content="#ffffff"> -->
    <title>{{ $title }}</title>
    <link rel="icon" type="image/png" href="{{ asset(config('app.favicon')) }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+TC:wght@100;200;300;400;500;700&display=swap"
        rel="stylesheet">
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.18/index.global.min.js'></script>
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    <!-- <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script> -->
    @livewireStyles
    {{ $head ?? '' }}
    @vite(['resources/js/app.js', 'resources/css/app.css'])
    @vite('resources/js/modal.js')
    @include('partials.watermark-bg')
</head>

<body x-data="app()" class="antialiased watermark-bg bg-gray-100 {{ $bg }}"
    data-watermark="{{ session('AuthUser.DeptName') }} {{ session('AuthUser.name') }} {{ session('AuthUser.account_id') }},{{ now()->format('Y-m-d H:i:s') }},{{ request()->ip() }},WMS系統">
    <div class="h-[100dvh] flex flex-col">

        @if (!$isPrint && !$approvalIframe)
            @include('layouts.navigation-menu')
        @endif
        <main class="flex-1 overflow-auto">
            {{ $slot }}
        </main>
    </div>
    @stack('modals')
    @livewireScripts
    @stack('scripts')
    @include('partials.auth-js')
</body>

</html>
