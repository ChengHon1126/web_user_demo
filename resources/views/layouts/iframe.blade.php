<!DOCTYPE html>
<html lang="zh-TW" data-theme="masada">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title }}</title>
        <link rel="icon" type="image/png" href="{{ asset(config('app.favicon')) }}">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+TC:wght@100;200;300;400;500;700&display=swap" rel="stylesheet">
        <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.18/index.global.min.js'></script>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
        @livewireStyles
        @vite(['resources/js/app.js', 'resources/css/app.css'])
        @vite('resources/js/modal.js')
    </head>
    <body x-data="app()" class="antialiased">
        <div class="h-[100dvh] flex flex-col">
            <main class="flex-1 overflow-auto">
                {{ $slot }}
            </main>
        </div>
        @stack('modals')
        @livewireScripts
        @include('partials.auth-js')
    </body>
</html>
