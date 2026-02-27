<x-app-layout :title="$title??''">
    <div class="index">        
        <x-toolbar title="指令管理"></x-toolbar>
        <x-table />
    </div>
</x-app-layout>
@vite('resources/js/admin/command.js')