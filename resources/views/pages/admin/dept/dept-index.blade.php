<x-app-layout :title="$title??''">
    <div class="index">
        <x-toolbar title="部門管理" :filter="['expand']"></x-toolbar>
        <x-table />
    </div>  
</x-app-layout>
@vite('resources/js/admin/dept.js')