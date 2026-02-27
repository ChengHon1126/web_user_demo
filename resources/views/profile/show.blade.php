<x-app-layout :title="$title??''">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div>
        <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
            <!--個人資料-->
            @if (Laravel\Fortify\Features::canUpdateProfileInformation())
                
                @livewire('profile.update-profile-information-form')
                <x-jet.section-border />
            @endif
            <!--大頭貼-->
            <div class="mt-10 sm:mt-0">
                
            </div>
            <!--更改密碼-->
            @if (Laravel\Fortify\Features::enabled(Laravel\Fortify\Features::updatePasswords()))
                <div class="mt-10 sm:mt-0">
                    @livewire('profile.update-password-form')
                </div>
                <x-jet.section-border />
            @endif
            <!--兩步驟驗證-->
            @if (Laravel\Fortify\Features::canManageTwoFactorAuthentication())
                {{-- 
                <div class="mt-10 sm:mt-0">
                    @livewire('profile.two-factor-authentication-form')
                </div>
                <!-- <x-jet.section-border /> -->
                --}}
            @endif
            <!--瀏覽器登入紀錄-->
            <div class="mt-10 sm:mt-0">
                {{-- 
                @livewire('profile.logout-other-browser-sessions-form')
                --}}
            </div>
            <!---->
            @if (Laravel\Jetstream\Jetstream::hasAccountDeletionFeatures())
                {{--
                <!-- <x-jet.section-border /> -->
                <div class="mt-10 sm:mt-0">
                    @livewire('profile.delete-user-form')
                </div>
                --}}
            @endif
        </div>
    </div>
</x-app-layout>
