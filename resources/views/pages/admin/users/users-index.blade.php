<x-app-layout :title="$title??''">
    <div class="index">
        <x-toolbar title="帳號管理" :filter="['header', 'excel']"></x-toolbar>
        <x-table />
        <x-filter>
            <fieldset class="fieldset">
                <div>
                    <label class="label">角色</label>
                    <input type="text" name="name" class="input w-full" value="" />
                </div>
            </fieldset>
        </x-filter>
    </div>
</x-app-layout>
@vite('resources/js/admin/users.js')