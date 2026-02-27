<x-app-layout :title="$title??''">
    <div class="index">
        <x-toolbar title="角色管理" subtitle="權限"></x-toolbar>
        <x-table />
    </div>  
</x-app-layout>
@vite('resources/js/admin/roles.js')