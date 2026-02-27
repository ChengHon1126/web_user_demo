<x-jet.form-section submit="updateProfileInformation">
    <x-slot name="title">
        個人資料
    </x-slot>

    <x-slot name="description">
        更新您帳戶的個人資料與大頭貼。
    </x-slot>

    <x-slot name="form">
        <!-- Profile Photo -->
        @if (Laravel\Jetstream\Jetstream::managesProfilePhotos())
        
            <div x-data="{photoName: null, photoPreview: null}" class="col-span-6 sm:col-span-4">
                <!-- Profile Photo File Input -->
                <input type="file" id="photo" class="hidden"
                            wire:model.live="photo"
                            x-ref="photo"
                            x-on:change="
                                    photoName = $refs.photo.files[0].name;
                                    const reader = new FileReader();
                                    reader.onload = (e) => {
                                        photoPreview = e.target.result;
                                    };
                                    reader.readAsDataURL($refs.photo.files[0]);
                            " />

                <x-jet.label for="photo" value="大頭貼" />

                <!-- Current Profile Photo -->
                <div class="mt-2" x-show="! photoPreview">
                    <img src="{{ $this->user->profile_photo_url }}" alt="{{ $this->user->name }}" class="rounded-full size-20 object-cover">
                </div>

                <!-- New Profile Photo Preview -->
                <div class="mt-2" x-show="photoPreview" style="display: none;">
                    <span class="block rounded-full size-20 bg-cover bg-no-repeat bg-center"
                          x-bind:style="'background-image: url(\'' + photoPreview + '\');'">
                    </span>
                </div>

                <x-jet.secondary-button class="mt-2 me-2 cursor-pointer" type="button" x-on:click.prevent="$refs.photo.click()">
                    選擇新照片
                </x-jet.secondary-button>

                @if ($this->user->profile_photo_path)
                    <x-jet.secondary-button type="button" class="mt-2 cursor-pointer" wire:click="deleteProfilePhoto">
                        移除照片
                    </x-jet.secondary-button>
                @endif

                <x-jet.input-error for="photo" class="mt-2" />
            </div>
        @endif

        <!-- Name -->
        {{-- 
        <div class="col-span-6 sm:col-span-4">
            <x-jet.label for="name" value="姓名" />
            <x-jet.input id="name" type="text" class="mt-1 block w-full" wire:model="state.name" required autocomplete="name" />
            <x-jet.input-error for="name" class="mt-2" />
        </div>
        --}}

        <!-- Email -->
        {{-- 
        <div class="col-span-6 sm:col-span-4">
            <x-jet.label for="email" value="{{ __('Email') }}" />
            <x-jet.input id="email" type="email" class="mt-1 block w-full" wire:model="state.email" required autocomplete="username" />
            <x-jet.input-error for="email" class="mt-2" />

            @if (Laravel\Fortify\Features::enabled(Laravel\Fortify\Features::emailVerification()) && ! $this->user->hasVerifiedEmail())
                <p class="text-sm mt-2">
                    {{ __('Your email address is unverified.') }}

                    <button type="button" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" wire:click.prevent="sendEmailVerification">
                        {{ __('Click here to re-send the verification email.') }}
                    </button>
                </p>

                @if ($this->verificationLinkSent)
                    <p class="mt-2 font-medium text-sm text-green-600">
                        {{ __('A new verification link has been sent to your email address.') }}
                    </p>
                @endif
            @endif
        </div>
        --}}
    </x-slot>

    <x-slot name="actions">
        <x-jet.action-message class="me-3" on="saved">
            已存檔
        </x-jet.action-message>

        <x-jet.button wire:loading.attr="disabled" wire:target="photo">
            儲存
        </x-jet.button>
    </x-slot>
</x-jet.form-section>
