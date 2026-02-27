<x-jet.form-section submit="updatePassword">
    <x-slot name="title">
        更改密碼
    </x-slot>

    <x-slot name="description">
        請確保您的帳戶使用一組長且隨機的密碼，以維護安全性。
    </x-slot>

    <x-slot name="form">
        <div class="col-span-6 sm:col-span-4">
            <x-jet.label for="current_password" value="目前的密碼" />
            <x-jet.input id="current_password" type="text" class="mt-1 block w-full" wire:model="state.current_password" autocomplete="current-password" />
            <x-jet.input-error for="current_password" class="mt-2" />
        </div>

        <div class="col-span-6 sm:col-span-4">
            <x-jet.label for="password" value="新密碼" />
            <x-jet.input id="password" type="text" class="mt-1 block w-full" wire:model="state.password" autocomplete="new-password" />
            <x-jet.input-error for="password" class="mt-2" />
        </div>

        <div class="col-span-6 sm:col-span-4">
            <x-jet.label for="password_confirmation" value="確認密碼" />
            <x-jet.input id="password_confirmation" type="text" class="mt-1 block w-full" wire:model="state.password_confirmation" autocomplete="new-password" />
            <x-jet.input-error for="password_confirmation" class="mt-2" />
        </div>
    </x-slot>

    <x-slot name="actions">
        <x-jet.action-message class="me-3" on="saved">
            已存檔
        </x-jet.action-message>

        <x-jet.button>
           儲存
        </x-jet.button>
    </x-slot>
</x-jet.form-section>
