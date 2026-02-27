<nav class="navbar {{ $isNewYearClass ? 'new-year-bg' : 'bg-primary' }} min-h-8 py-0 font-normal">
    <div class="navbar-start">
        <!-- 手機版漢堡選單 -->
        <div class="dropdown lg:hidden">
            <div tabindex="0" role="button" class="btn btn-ghost text-white">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16">
                    </path>
                </svg>
            </div>
            <ul tabindex="0"
                class="dropdown-content z-[99999999999] max-h-[calc(100dvh-50px)] overflow-y-auto menu p-2 shadow-lg bg-white rounded-lg w-64 !fixed left-0 top-[50px] w-screen !scale-100 !m-0 flex-nowrap">
                <li><a href="{{ route('dashboard') }}" class="hover:bg-blue-50 hover:text-primary">首頁</a></li>
                <!-- <li></li> -->
                @include('layouts.main-menu-items')
            </ul>
        </div>

        <!-- 桌面版標誌 -->
        <a href="{{ route('dashboard') }}"
            class="text-xl text-white font-semibold h-[50px] flex items-center px-3 hidden lg:flex relative">
            WMS
        </a>
    </div>

    <!-- 主選單 -->
    <div class="navbar-center py-0">
        <!-- 手機版標誌 -->
        <a href="{{ route('dashboard') }}"
            class="text-lg text-white font-semibold h-[50px] flex items-center lg:hidden py-0 px-4 h-12 min-h-12">
            WMS
        </a>

        <!-- 桌面版選單 -->
        <ul class="menu menu-horizontal gap-0 hidden lg:flex px-0 py-0">
            @include('layouts.main-menu-items')
        </ul>
    </div>

    <!-- 右側選單 - Jetstream 組件 -->
    <div class="navbar-end">
        <div class="flex items-center gap-2">

            <!-- Settings Dropdown -->
            <div class="dropdown dropdown-end">
                <div tabindex="0" role="button"
                    class="flex items-center px-0 py-0 text-white h-[50px] hover:text-gray-200 cursor-pointer">
                    @if (!Str::contains(Auth::user()->profile_photo_url, 'ui-avatars.com'))
                        <div class="avatar mr-1">
                            <div class="w-8 rounded-full">
                                <img src="{{ Auth::user()->profile_photo_url }}" alt="{{ Auth::user()->name }}" />
                            </div>
                        </div>
                    @endif
                    @if (Auth::user()->isImpersonated())
                        <div class="flex flex-col text-right mr-2 whitespace-nowrap">
                            <span
                                class="text-sm yellow">{{ session('ImpersonatedUser.name') }}({{ session('ImpersonatedUser.account_id') }})</span>
                            <span
                                class="text-xs yellow">{{ session('ImpersonatedUser.dept_name') }}({{ session('ImpersonatedUser.post_name') }})</span>
                        </div>
                    @else
                        <div class="flex flex-col text-right mr-2 whitespace-nowrap">
                            <span
                                class="text-sm">{{ session('AuthUser.name') }}({{ session('AuthUser.account_id') }})</span>
                            <span
                                class="text-xs">{{ session('AuthUser.dept_name') }}({{ session('AuthUser.post_name') }})</span>
                        </div>
                    @endif
                    <svg class="w-4 h-4 ml-1 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </div>


                <ul tabindex="0" class="dropdown-content z-[99999999999] menu p-2 shadow-lg bg-white rounded-lg w-48">
                    <li class="menu-title text-xs text-gray-400 px-4 py-2">語言設定</li>
                    <li><a href="{{ route('locale.change', 'zh_TW') }}"
                            class="hover:bg-blue-50 hover:text-primary ft14 {{ app()->getLocale() == 'zh_TW' ? 'text-primary font-semibold' : '' }}">🇹🇼
                            繁體中文</a></li>
                    <li><a href="{{ route('locale.change', 'vi') }}"
                            class="hover:bg-blue-50 hover:text-primary ft14 {{ app()->getLocale() == 'vi' ? 'text-primary font-semibold' : '' }}">🇻🇳
                            Tiếng Việt</a></li>
                    <li><a href="{{ route('locale.change', 'id') }}"
                            class="hover:bg-blue-50 hover:text-primary ft14 {{ app()->getLocale() == 'id' ? 'text-primary font-semibold' : '' }}">🇮🇩
                            Bahasa Indonesia</a></li>

                    @if (Auth::user()->account_id == 'M0006')
                        <li class="menu-title text-xs text-gray-400 px-4 py-2">管理切換</li>
                        <li><a href="/admin/users/M0361/impersonate"
                                class="hover:bg-blue-50 hover:text-blue-600">模擬昭哥</a></li>
                    @endif

                    <li class="menu-title text-xs text-gray-400 px-4 py-2">管理帳戶</li>
                    @if (Auth::user()->isImpersonated())
                        <li><a href="{{ route('admin.users.stopImpersonate', session('ImpersonatedUser.account_id')) }}"
                                class="hover:bg-blue-50 hover:text-blue-600">結束模擬</a></li>
                    @endif
                    <li><a href="{{ route('profile.show') }}" class="hover:bg-blue-50 hover:text-primary">個人資料</a></li>
                    @if (Laravel\Jetstream\Jetstream::hasApiFeatures())
                        <li><a href="{{ route('api-tokens.index') }}" class="hover:bg-blue-50 hover:text-blue-600">API
                                Tokens</a></li>
                    @endif
                    <li>
                        <button type="button" onclick="document.getElementById('logout-form').submit();"
                            class="w-full text-left hover:bg-red-50 hover:text-red-600 px-4 py-2">
                            登出
                        </button>
                    </li>
                    <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">
                        @csrf
                    </form>
                </ul>
            </div>
        </div>
    </div>
</nav>
