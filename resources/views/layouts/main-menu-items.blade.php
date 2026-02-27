@foreach ($menuItems as $menu)
    <!-- 桌面版：dropdown hover -->
    @php
        $currentPath = trim(request()->path(), '/');
        // 判斷是否有任一子選單 url 等於目前網址
        $isActive = collect($menu['items'])->contains(function ($item) use ($currentPath) {
            $itemPath = ltrim(parse_url($item['url'], PHP_URL_PATH), '/');
            return Str::startsWith($currentPath, $itemPath);
        });
    @endphp
    <li
        class="dropdown dropdown-hover lg:block hidden 
        {{ $isActive ? ($isNewYearClass ? 'new-year-active' : 'active bg-blue-100') : '' }}">
        <div tabindex="0" role="button"
            class="
                {{ $isNewYearClass ? 'new-year-text' : 'text-white' }}
                font-normal h-[50px] py-0 flex items-center px-1 2xl:px-2 text-sm 2xl:text-base">
            {{ $menu['title'] }}
        </div>
        <ul tabindex="0"
            class="dropdown-content z-[99999999999] menu m-0 p-2 shadow-lg 
            {{ $isNewYearClass ? 'new-year-bg' : 'bg-white' }}
            dark:bg-black/80 rounded-lg w-52 border border-gray-200 !mt-0 max-h-[80dvh] overflow-y-auto w-max" ">
              @foreach ($menu['items'] as $item)
            @php
                $itemPath = ltrim(parse_url($item['url'], PHP_URL_PATH), '/');
                $itemActive = Str::startsWith($currentPath, $itemPath);
                $isExternal = $item['is_external'] ?? false;
            @endphp
            <li>
                <a href="{{ $item['url'] }}" class="hover:text-primary {{ $itemActive ? 'text-primary' : '' }}"
                    @if ($isExternal) target="_blank" rel="noopener noreferrer" @endif>
                    {{ $item['label'] }}
                    @if ($isExternal)
                        <!-- <svg class="w-3 h-3 ml-1 inline" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M4.25 5.5a.75.75 0 00-.75.75v8.5c0 .414.336.75.75.75h8.5a.75.75 0 00.75-.75v-4a.75.75 0 011.5 0v4A2.25 2.25 0 0112.75 17h-8.5A2.25 2.25 0 012 14.75v-8.5A2.25 2.25 0 014.25 4h5a.75.75 0 010 1.5h-5z" clip-rule="evenodd" />
                                <path fill-rule="evenodd" d="M6.194 12.753a.75.75 0 001.06.053L16.5 4.44v2.81a.75.75 0 001.5 0v-4.5a.75.75 0 00-.75-.75h-4.5a.75.75 0 000 1.5h2.553l-9.056 8.194a.75.75 0 00-.053 1.06z" clip-rule="evenodd" />
                            </svg> -->
                    @endif
                </a>
            </li>
@endforeach
</ul>
</li>

<!-- 手機版：details/summary -->
<li class="lg:hidden">
    <details @if ($isActive) open @endif>
        <summary class="hover:text-primary">{{ $menu['title'] }}</summary>
        <ul class="p-2">
            @foreach ($menu['items'] as $item)
                @php
                    $itemPath = ltrim(parse_url($item['url'], PHP_URL_PATH), '/');
                    $itemActive = Str::startsWith($currentPath, $itemPath);
                @endphp
                <li><a href="{{ $item['url'] }}"
                        class="hover:text-primary {{ $itemActive ? 'text-primary' : '' }}">{{ $item['label'] }}</a>
                </li>
            @endforeach
        </ul>
    </details>
</li>
@endforeach
