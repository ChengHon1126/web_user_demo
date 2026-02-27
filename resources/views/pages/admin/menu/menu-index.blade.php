<x-app-layout :title="$title??''">
    <div class="index">        
        <x-toolbar title="選單管理" create="新增選單" :filter="['expand']"></x-toolbar>
        <x-table />
    </div>
</x-app-layout>
@vite('resources/js/admin/menu.js')