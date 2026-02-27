<x-guest-layout>
    <div class="login_div min-h-screen flex items-center justify-center bg-gray-100"
        style="background-color: #8d949e;user-select: none;">
        <div
            class="login-inner bg-white rounded-3xl shadow-lg flex flex-col md:flex-row w-full max-w-5xl overflow-hidden">
            <div class="login-bg flex flex-col justify-center items-center md:w-6/10 bg-gradient-to-br from-blue-100 to-blue-300 px-16 px-12 py-20 md:py-0 text-center"
                style="background-image: url('{{ asset('images/login-bg.png') }}'); background-size: cover; background-position: center;">
                <h2 class="text-4xl mb-2" style="font-weight: 500;font-family: 'Montserrat', 'sans-serif';color: #777;">
                    Welcome </h2>
                <p class="text-2xl" style="color: #777;">內部管理系統</p>
            </div>
            <div class="login-form flex flex-col justify-center md:w-4/10 py-30 px-12">
                <x-jet.validation-errors class="mb-4" />
                @session('status')
                    <div class="mb-4 font-medium text-sm text-green-600">
                        {{ $value }}
                    </div>
                @endsession

                <form method="POST" action="{{ route('login') }}" autocomplete="off">
                    @csrf

                    <div class="login-text text-4xl mb-8 font-bold "
                        style="font-family: 'Montserrat', 'sans-serif';color: #777;">
                        Sign In
                    </div>

                    <div class="flex items-center mt-1 w-full rounded-full bg-white border-gray-300 border">
                        <span class="pl-5 text-gray-300 absolute">
                            <i class="fa-solid fa-user"></i>
                        </span>
                        <x-jet.input id="account_id"
                            class="flex-1 pl-11 !rounded-full bg-transparent border-0 focus:ring-0" type="text"
                            name="account_id" placeholder="工號" :value="old('account_id')" required autofocus
                            autocomplete="username" />
                    </div>

                    <div class="flex items-center mt-1 w-full rounded-full bg-white border-gray-300 border mt-4">
                        <span class="pl-5 text-gray-300 absolute">
                            <i class="fa-solid fa-lock"></i>
                        </span>
                        <x-jet.input id="password"
                            class="flex-1 pl-11 !rounded-full bg-transparent border-0 focus:ring-0" type="password"
                            name="password" placeholder="密碼" required autocomplete="current-password" />
                    </div>

                    <div class="block mt-4 pl-2 login-remember">
                        <label for="remember_me" class="flex items-center cursor-pointer user-select-none"
                            style="user-select: none;">
                            <x-jet.checkbox id="remember_me" name="remember" />
                            <span class="ms-2 text-sm text-gray-600">記住我</span>
                        </label>
                    </div>

                    <div class="flex items-center justify-end mt-4">
                        <x-jet.button
                            class="!w-full !rounded-full !py-3 !text-center !flex !items-center !justify-center !text-base"
                            style="background-color: oklch(0.67 0.11 256.51);">登入</x-jet.button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-guest-layout>
<script>
    const winHeight = window.innerHeight;
    if (winHeight === 282) {
        document.querySelector('.login_div').classList.add('iframe-bg');
        //document.getElementById('login-bg').style.display = 'none';
    }
    document.addEventListener('DOMContentLoaded', function() {
        const winHeight = window.innerHeight;
        if (winHeight === 282) {
            document.querySelector('.login_div').classList.add('iframe-bg');
            //document.getElementById('login-bg').style.display = 'none';
        }
    });
</script>
