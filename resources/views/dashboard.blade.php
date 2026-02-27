<x-app-layout :title="$title ?? ''">
    <div class="py-4 px-4 lg:h-full bg-[#92929247] dark:bg-[#000000ad]">
        <div class="flex flex-col lg:flex-row justify-between h-full gap-4">
            <div class="flex flex-col gap-4 basis-[280px]">
                <div
                    class="bg-white/80 dark:bg-black/80 rounded-xl shadow-md py-8 px-6 overflow-y-auto flex flex-col relative">
                    @if (auth()->user()->hasRole('超級管理員'))
                        <div class="absolute flex gap-4 top-4 right-4">
                            <div class="cursor-pointer text-gray-400 hover:text-gray-600" @click="changeMode()"><i
                                    class="fa-solid fa-circle-half-stroke"></i></div>
                            <!-- <div class="cursor-pointer text-gray-400 hover:text-gray-600"><i class="fa-regular fa-bell"></i></div> -->
                        </div>
                    @endif
                    <div class="flex flex-col items-center justify-center">
                        @php
                            $user = Auth::user()->isImpersonated() ? session('ImpersonatedUser') : session('AuthUser');
                        @endphp
                        <!-- 頭像 -->
                        @if (Str::contains(Auth::user()->profile_photo_url, 'ui-avatars.com'))
                            <a class="avatar" href="user/profile">
                                <div class="ring-primary ring-offset-base-100 w-24 rounded-full ring-2 ring-offset-2">
                                    <img class="object-top object-center"
                                        src="/images/{{ ($user['sex'] ?? 0) == 0 ? 'man' : 'woman' }}1.png" />
                                </div>
                            </a>
                        @else
                            <a class="avatar" href="user/profile">
                                <div class="ring-primary ring-offset-base-100 w-24 rounded-full ring-2 ring-offset-2">
                                    <img class="object-top object-center" src="{{ Auth::user()->profile_photo_url }}" />
                                </div>
                            </a>
                        @endif
                        <!-- 人名 -->
                        <div class="text-lg mt-1 text-center">
                            <div class="text-lg">{{ $user['name'] ?? '' }}</div>
                            <div class="text-xs text-gray-400">{{ $user['post_name'] ?? '' }}</div>
                        </div>
                        <!-- 職稱 -->

                        <div class="text-sm text-gray-500 mt-4">
                            <table class="w-full text-sm text-gray-600 dark:text-gray-100 whitespace-nowrap">
                                <tbody>
                                    <tr>
                                        <td class="font-semibold pr-2" style="width: 60px;">工號</td>
                                        <td style="width: 180px;">: {{ $user['account_id'] ?? '' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="font-semibold pr-2">部門</td>
                                        <td>: {{ $user['dept_name'] ?? '' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="font-semibold pr-2">Email</td>
                                        <td>: {{ $user['email'] ?? '' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div
                    class="bg-white/80 dark:bg-black/80 rounded-xl shadow-md py-8 px-6 overflow-y-auto flex-1 flex flex-col">

                    <ul class="list overflow-y-auto gap-2">
                        {{-- <li class="flex rounded-md bg-[#d68d8d] text-white"> --}}
                        <li class="flex bg-[#ddd] dark:bg-[#555] rounded-md">
                            <a class="py-2 px-4 w-full" target="_blank" href="/approval/purchase_orders"><i
                                    class="fa-solid fa-file-pen w-[20px] text-center"></i> 採購單</a>

                        </li>
                        <li class="flex bg-[#ddd] dark:bg-[#555] rounded-md">
                            <a class="py-2 px-4 w-full" target="_blank" href="/approval/sale_orders"><i
                                    class="fa-solid fa-envelope w-[20px] text-center"></i> 銷售訂單</a>
                        </li>
                        {{--
                        <li class="flex bg-[#ddd] dark:bg-[#555] rounded-md">
                            <a class="py-2 px-4 w-full" target="_blank" href="https://cloud.masada.com.tw:1846/"><i
                                    class="fa-solid fa-cloud w-[20px] text-center"></i> 雲端空間</a>
                        </li>
                        <li class="flex bg-[#ddd] dark:bg-[#555] rounded-md">
                            <a class="py-2 px-4 w-full" href="/meeting"><i
                                    class="fa-solid fa-link w-[20px] text-center"></i> 會議連結</a>
                        </li>
                        <li class="flex bg-[#ddd] dark:bg-[#555] rounded-md">
                            <a class="py-2 px-4 w-full" target="_blank"
                                href="http://booking.masada.com.tw/bookingroom"><i
                                    class="fa-solid fa-display w-[20px] text-center"></i> 會議室預約</a>
                        </li>
                        <li class="flex bg-[#ddd] dark:bg-[#555] rounded-md">
                            <a class="py-2 px-4 w-full" target="_blank"
                                href="https://bpm.masada.com.tw/sys/profile/index.jsp#system/systemview"><i
                                    class="fa-solid fa-fish w-[20px] text-center"></i> 藍凌後臺</a>
                        </li>
                        <li class="flex bg-[#ddd] dark:bg-[#555] rounded-md">
                            <a class="py-2 px-4 w-full" target="_blank"
                                href="https://bpm.masada.com.tw/km/review/?mydoc=create#j_path=%2FlistCreate"><i
                                    class="fa-solid fa-fish w-[20px] text-center"></i> 藍凌系統(流程管理)</a>
                        </li>
                        <li class="flex bg-[#ddd] dark:bg-[#555] rounded-md">
                            <a class="py-2 px-4 w-full" target="_blank"
                                href="https://bpm.masada.com.tw/sys/news/index.jsp?j_module=true#j_path=%2FallNews&cri.q=docStatus%3A30"><i
                                    class="fa-solid fa-fish w-[20px] text-center"></i> 藍凌系統(公告欄)</a>
                        </li>
                        <li class="flex bg-[#ddd] dark:bg-[#555] rounded-md">
                            <a class="py-2 px-4 w-full" target="_blank" href="https://masada-tw.com"><i
                                    class="fa-solid fa-earth-americas w-[20px] text-center"></i> 永佳捷官網</a>
                        </li>
                        <li class="flex bg-[#ddd] dark:bg-[#555] rounded-md">
                            <a class="py-2 px-4 w-full" target="_blank"
                                href="https://www.masada.com.tw/masada_gps/download_apk.php"><i
                                    class="fa-solid fa-location-arrow w-[20px] text-center"></i> MASADA GPS 下載</a>
                        </li>
                        @if (auth()->user()->hasRole('超級管理員'))
                            @php
                                $dutyUsers = ['碧涵', '嘉元', '俊彬', '梓誠', '翔國'];

                                // 設定開始日期 (2025-02-23 是第 8 週)
                                $startDate = new DateTime('2026-02-23');
                                $startWeek = (int) $startDate->format('W');
                                $currentDate = new DateTime();
                                $currentWeek = (int) $currentDate->format('W');

                                // 計算從開始日期到現在經過了幾週
                                $weeksPassed = $currentWeek - $startWeek;

                                if ($currentDate < $startDate) {
                                    // 如果還沒到開始日期,顯示放假中
                                    $currentDuty = '放假中';
                                    $adjective = '';
                                    $emoji = '🏖️';
                                } else {
                                    // 從開始日期開始輪值 (使用正確的餘數計算)
                                    $weekIndex =
                                        (($weeksPassed % count($dutyUsers)) + count($dutyUsers)) % count($dutyUsers);
                                    $currentDuty = $dutyUsers[$weekIndex];

                                    // 小彩蛋：隨機形容詞與 emoji
                                    $adjectives = [
                                        '活力滿滿的',
                                        '超帥氣的',
                                        '超給力的',
                                        '可靠的',
                                        '溫暖的',
                                        '專注的',
                                        '眼神死',
                                        '迅速的',
                                        '沉著的',
                                        '想休假',
                                        '細心的',
                                        '暴走中',
                                    ];
                                    $emojis = ['🌟', '🚀', '😄', '💡', '🧠', '🍀', '🔥', '🛠️', '🦾', '🎯'];
                                    $adjective = $adjectives[array_rand($adjectives)];
                                    $emoji = $emojis[array_rand($emojis)];
                                }
                            @endphp
                            <li class="flex bg-[#d68d8d] text-white rounded-md">
                                <span class="py-2 px-4 w-full">
                                    <i class="fa-solid fa-face-smile-beam w-[20px] text-center"></i>
                                    值日生：{{ $adjective . $currentDuty . $emoji }}
                                </span>
                            </li>
                        @endif --}}
                    </ul>
                    @if (auth()->user()->hasRole('資訊處-資訊工程師'))
                    @endif
                </div>
            </div>
            <div class="flex flex-col gap-4 flex-[3]">
                <div
                    class="bg-white/80 dark:bg-black/80 rounded-xl shadow-md flex-1 py-8 px-6 h-full flex flex-col gap-2">
                    <div
                        class="text-lg text-base tracking-wide text-lg flex items-center justify-between z-10 text-gray-500 dark:text-gray-300">
                        <div class="flex gap-6 select-none">
                            <div class="indicator">
                                <span
                                    class="indicator-item badge badge-error text-white h-[20px] px-[6px] left-full -translate-y-1/2 translate-x-0 ml-[-3px] ft12"
                                    x-ref="signBadge">0</span>
                                <div class="place-items-center cursor-pointer xblue !no-underline" @click="tab = 'sign'"
                                    :class="tab === 'sign' ? 'border-b-3 border-blue-500 font-bold' : ''">
                                    <i class="fa-solid fa-pen-to-square mr-1"></i>待處理
                                </div>
                            </div>
                            <div class="indicator">
                                <span
                                    class="indicator-item badge badge-ghost dark:bg-[#555] h-[20px] px-[6px] left-full -translate-y-1/2 translate-x-0 ml-[-3px] ft12 border-0"
                                    x-ref="doneBadge">0</span>
                                <div class="place-items-center cursor-pointer xblue !no-underline" @click="tab = 'done'"
                                    :class="tab === 'done' ? 'border-b-3 border-blue-500 font-bold' : ''">
                                    <i class="fa-regular fa-square-check"></i> 已處理
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 relative z-10">
                            @if (auth()->user()->hasRole('超級管理員'))
                                {{-- <div class="absolute bottom-full ft13 text-center pb-0.5 px-2 leading-tight green font-bold"
                                    title="所有單/本月完成的單*100%" x-cloak x-show="signDeptFilter">
                                    <span>完成率</span>
                                    <span x-text="completionRate + '%'"></span>
                                </div>
                                <select class="select input rounded-full 2xl:w-[200px] cursor-pointer px-2 ft13"
                                    x-model="signDeptFilter" x-ref="signDeptSelect">
                                    <option value="">全部部門</option>
                                    <option value="售後服務總處+工務物流管理部+服務支援部+契約部+會計暨主計處+會計部" data-start="2025-10-01"
                                        data-end="2025-10-31">售服+會計 (10/01-10/31)</option>
                                    <option value="採購發包總處+採購部+工程發包部+廠務部+設計部+工廠倉庫管理部" data-start="2025-12-01"
                                        data-end="2025-12-31">採購+廠務 (12/01-12/31)</option>
                                    <option value="營銷處+新梯營銷部+工事部+工務部+維修保養部+自裝部+市場推廣處+市場行銷部+業務部"
                                        data-start="2025-12-19" data-end="2026-01-31">營銷+市場 (12/19-01/31)</option>
                                    <option value="資訊處" :data-start="currentMonthStart" :data-end="currentMonthEnd">
                                        自提優化(本月)</option>
                                    <option value="品証處+製造品保部+工務品保部" data-start="2020-01-01" data-end="2099-12-31">品証
                                    </option>
                                    <option value="other" data-start="2020-01-01" data-end="2099-12-31">孤兒</option>
                                </select> --}}
                            @endif



                            <input type="text" class="input input-bordered rounded-full w-[170px]" placeholder="搜尋.."
                                x-model="search">
                            <div class="dropdown dropdown-end">
                                <!-- 觸發按鈕 -->
                                <div tabindex="0" role="button" class="btn btn-ghost btn-sm rounded-full">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </div>

                                <!-- 下拉選單內容 -->
                                <ul tabindex="0"
                                    class="dropdown-content menu bg-white rounded-box !z-[999] w-52 p-2 shadow gap-2">
                                    <li>
                                        <button
                                            class="hover:text-blue-700 input rounded-full cursor-pointer flex items-center justify-center w-auto px-2 ft13"
                                            @click="toggleDept()">
                                            <span x-text="showDept ? '隱藏部門' : '顯示部門'"></span>
                                        </button>
                                    </li>
                                    <li>
                                        <button
                                            class="hover:text-blue-700 input rounded-full cursor-pointer flex items-center justify-center w-auto px-2 ft13"
                                            @click="toggleCheckbox()">
                                            <span x-text="showCheckbox ? '隱藏勾選框' : '顯示勾選框'"></span>
                                        </button>
                                    </li>
                                    <li>
                                        <button
                                            class="hover:text-blue-700 input rounded-full cursor-pointer flex items-center justify-center w-auto px-2 ft13"
                                            @click="batchPrint()">
                                            <span><!--<i class="fa-solid fa-print mr-2"></i>-->批次列印</span>
                                        </button>
                                    </li>
                                </ul>
                            </div>

                        </div>
                    </div>
                    <ul class="list overflow-y-auto max-h-[400px] lg:max-h-none leading-[18px]">
                        @if (auth()->user()->hasRole('超級管理員'))
                            <!-- 日期區間提示 -->
                            <li>
                                <span class="ft12 text-gray-500 dark:text-gray-400 ml-2"
                                    x-show="tab === 'sign' && signDeptFilter">(顯示區間:全部)</span>
                                <span class="ft12 text-gray-500 dark:text-gray-400 ml-2"
                                    x-show="tab === 'done' && dateRangeHint" x-text="'(' + dateRangeHint + ')'"></span>
                            </li>
                        @endif
                        <template x-if="tab === 'sign'">
                            <template x-for="(item, idx) in filteredItems" :key="item.fd_id + '-' + idx">
                                <div class="list-row px-0 py-1 gap-2">
                                    <div class="ft16 font-semibold opacity-50 w-[50px] flex items-center tabular-nums"
                                        x-text="(() => { const d = new Date(item.start_date); const mm = String(d.getMonth() + 1).padStart(2, '0'); const dd = String(d.getDate()).padStart(2, '0'); return `${mm}/${dd}`; })()">
                                    </div>
                                    <a class="flex items-center" :href="item.url" target="_blank" data-sign-link>
                                        <div class="gap-2">
                                            <span
                                                class="ft12 bg-[#888888] dark:bg-[#555] text-white rounded-full px-1.5"
                                                x-text="item.cate"></span>
                                            <span class="ft14 red px-0" x-show="item.is_press">[催辦]</span>
                                            <span class="ft14 red px-0"
                                                x-text="item.fd_urgency == 1 ? '[緊急]' : (item.fd_urgency == 2 ? '[急]' : '')"></span>
                                            <span class="ft14 opacity-80" x-text="item.doc_subject"></span>
                                        </div>
                                    </a>
                                    <div class="flex items-center gap-2">

                                        <div class="flex items-center" :data="item.bpm"
                                            x-show="item.bpm>=2 && showCheckbox">
                                            <label class="checkbox-wrapper">
                                                <input type="checkbox" class="item-checkbox"
                                                    :value="item.uuid ?? item.fd_id" x-model="selectedIds">
                                            </label>
                                        </div>
                                        <div class="cursor-pointer transition ft16"
                                            :class="{
                                                'text-gray-400': item.star === 0,
                                                'text-yellow-400': item.star === 1,
                                                'red': item.star === 2
                                            }"
                                            @click="updateStar(item)" title="點擊切換星星顏色">
                                            <i :class="item.star === 0 ? 'fa-regular fa-star' : 'fa-solid fa-star'"></i>
                                        </div>
                                        <div class="flex flex-col items-end">
                                            <template x-if="item.account_id">
                                                <div class="text-right">
                                                    <div class="flex justify-end">
                                                        <span class="ft13 opacity-80" x-text="item.name"></span>
                                                        <span class="ft12 opacity-50"
                                                            x-html="'(' + item.account_id + ')'"></span>
                                                    </div>
                                                    <div class="ft13 opacity-80" x-text="item.dept_name"
                                                        x-show="showDept"></div>
                                                </div>
                                            </template>
                                            <template x-if="!item.account_id">
                                                <div class="text-right">
                                                    <div class="flex">
                                                        <span
                                                            class="ft13 opacity-80 h-[36px] flex items-center">System</span>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </template>
                        <template x-if="tab === 'done'">
                            <template x-for="(item, idx) in filteredItems" :key="item.fd_id + '-' + idx">
                                <a class="list-row px-0 py-1 gap-2" :href="item.url" target="_blank">
                                    <div class="ft16 font-semibold opacity-50 w-[50px] flex items-center tabular-nums"
                                        x-text="(() => { const d = new Date(item.sort_time); const mm = String(d.getMonth() + 1).padStart(2, '0'); const dd = String(d.getDate()).padStart(2, '0'); return `${mm}/${dd}`; })()">
                                    </div>
                                    <div class="flex items-center">
                                        <div class="gap-2">
                                            <span class="ft12 bg-[#888888] text-white rounded-full px-1.5"
                                                x-text="item.cate"></span>
                                            <span class="ft14 opacity-80" x-text="item.doc_subject"></span>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <div class="pr-2 w-[50px] text-center"
                                            :class="{
                                                'orange': item.status == 0,
                                                'blue2': item.status == 2,
                                                'green': item.status == 3,
                                                'red2': item.status == 4
                                            }"
                                            x-text="item.status_name"></div>
                                        <div class="flex flex-col items-end">
                                            <template x-if="item.account_id">
                                                <div class="text-right">
                                                    <div class="flex justify-end">
                                                        <span class="ft13 opacity-80" x-text="item.name"></span>
                                                        <span class="ft12 opacity-50"
                                                            x-html="'(' + item.account_id + ')'"></span>
                                                    </div>
                                                    <div class="ft13 opacity-80" x-text="item.dept_name"
                                                        x-show="showDept"></div>
                                                </div>
                                            </template>
                                            <template x-if="!item.account_id">
                                                <div class="text-right">
                                                    <div class="flex">
                                                        <span
                                                            class="ft13 opacity-80 h-[36px] flex items-center">System</span>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </a>
                            </template>
                        </template>
                        <template x-if="loading1">
                            <template x-for="i in 10" :key="i">
                                <div class="flex w-full flex-col gap-4 mb-0 mt-4">
                                    <div class="flex items-center gap-4">
                                        <div class="skeleton h-16 w-16 shrink-0"></div>
                                        <div class="flex flex-col gap-4 flex-1">
                                            <div class="skeleton h-5 w-100"></div>
                                            <div class="skeleton h-5 w-full"></div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </template>
                    </ul>
                </div>
            </div>
            <div class="flex flex-col gap-4 flex-[3]">
                <div
                    class="bg-white/80 dark:bg-black/80 rounded-xl shadow-md flex-1 py-8 px-6 h-full overflow-y-auto flex flex-col gap-2 z-10 text-gray-500 dark:text-gray-300">
                    <div class="flex items-center justify-between text-lg text-base tracking-wide text-lg ">
                        <div class="flex gap-12 select-none">
                            <div class="indicator">
                                <span
                                    class="indicator-item badge badge-error h-[20px] px-[6px] left-full -translate-y-1/2 translate-x-0 ml-[-3px] ft12 border-0"
                                    x-ref="approvalBadge">0</span>
                                <div class="place-items-center !no-underline">
                                    <i class="fa-solid fa-pen-to-square mr-1"></i>我發起的簽核
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                class="hover:text-blue-700 input rounded-full cursor-pointer flex items-center justify-center"
                                @click="approvalFull = !approvalFull">
                                <span x-text="approvalFull ? '縮小' : '放大'"></span>
                            </button>
                            <select class="select input select-bordered rounded-full w-[120px] cursor-pointer"
                                x-model="approvalStatusFilter">
                                <option value="">全部狀態</option>
                                <option value="草稿">草稿</option>
                                <option value="審核中">審核中</option>
                                <option value="已通過">已通過</option>
                                <option value="已駁回">已駁回</option>
                                <option value="已作廢">已作廢</option>
                            </select>
                            <input type="text" class="input input-bordered rounded-full w-[170px]"
                                placeholder="搜尋.." x-model="searchApproval">
                        </div>
                    </div>
                    <ul class="list overflow-y-auto max-h-[400px] lg:max-h-none">
                        <template x-for="(item, idx) in filteredApprovals" :key="item.id">
                            <a class="list-row px-0 py-2 gap-2 items-center" :href="item.url" target="_blank">
                                <div class="ft16 font-semibold opacity-50 w-[50px] flex items-center tabular-nums"
                                    x-text="(() => { const d = new Date(item.start_date); const mm = String(d.getMonth() + 1).padStart(2, '0'); const dd = String(d.getDate()).padStart(2, '0'); return `${mm}/${dd}`; })()">
                                </div>
                                <div class="list-col-grow">
                                    <div class="ft14 opacity-80" x-text="item.subject"></div>
                                </div>
                                <div class="pr-2" :class="item.now_step_name === '結束' ? 'gray' : ''"
                                    x-text="item.now_step_name"></div>
                                <div class="pr-2 w-[50px] text-center"
                                    :class="{
                                        'orange': item.status == 0,
                                        'blue2': item.status == 2,
                                        'green': item.status == 3,
                                        'red2': item.status == 4
                                    }"
                                    x-text="item.status_name"></div>
                            </a>
                        </template>
                        <template x-if="loading2">
                            <template x-for="i in 4" :key="i">
                                <div class="flex w-full flex-col gap-4 mb-0 mt-4">
                                    <div class="flex items-center gap-4">
                                        <div class="skeleton h-16 w-16 shrink-0"></div>
                                        <div class="flex flex-col gap-4 flex-1">
                                            <div class="skeleton h-5 w-100"></div>
                                            <div class="skeleton h-5 w-full"></div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </template>
                    </ul>
                </div>
                <div class="bg-white/80 dark:bg-black/80 rounded-xl shadow-md flex-1 py-8 px-6 h-full overflow-y-auto flex flex-row gap-4"
                    x-show="!approvalFull">
                    <!-- 公告欄 -->
                    <div class="flex-1 flex flex-col gap-2">
                        <div class="flex items-center justify-between text-lg text-base tracking-wide text-lg">
                            <div>
                                <i class="fa-solid fa-clipboard mr-1"></i>
                                <div class="indicator">
                                    <div class="place-items-center pr-5">公告欄</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <a href="admin/announcement_request" title="新增公告">
                                    <i class="fa-solid fa-plus"></i>
                                </a>
                                <select class="select input select-bordered rounded-full w-[90px] cursor-pointer"
                                    x-model="announcementTypesFilter">
                                    <option value="">全部</option>
                                    @foreach ($announcementTypes as $type)
                                        <option value="{{ $type->id }}">{{ $type->type_name }}</option>
                                    @endforeach
                                </select>
                                <input type="text" class="input input-bordered rounded-full w-[170px]"
                                    placeholder="搜尋.." x-model="searchBoard">
                            </div>
                        </div>
                        <ul class="list overflow-y-auto max-h-[400px] lg:max-h-none gap-2">
                            <template x-for="(item, idx) in filteredBoards" :key="item.id">
                                <li class="px-0">
                                    <div class="cursor-pointer flex justify-between bg-[#e5e3e3] dark:bg-[#555] rounded-[10px] w-full flex px-3 py-[10px] text-[#333] dark:text-[#eee]"
                                        @click="openAnnouncement(item.id)">
                                        <div class="flex items-center gap-2">
                                            <span x-text="item.type.type_name"
                                                class="ft13 bg-[#888888] dark:bg-[#555] text-white rounded-full px-1.5 whitespace-nowrap"
                                                :class="item.type.color"></span>
                                            <span x-text="item.title"></span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="whitespace-nowrap" x-text="item.created_date"></span>
                                            <span class="whitespace-nowrap" x-text="item.creator.name"></span>
                                        </div>
                                    </div>
                                </li>
                            </template>
                            <template x-if="loading3">
                                <template x-for="i in 3" :key="i">
                                    <div class="flex w-full flex-col gap-4 mb-0 mt-4">
                                        <div class="flex items-center gap-4">
                                            <div class="skeleton h-16 w-16 shrink-0"></div>
                                            <div class="flex flex-col gap-4 flex-1">
                                                <div class="skeleton h-5 w-100"></div>
                                                <div class="skeleton h-5 w-full"></div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </template>
                        </ul>
                    </div>
                    <!-- 系統通知 -->
                    <div class="w-[180px] flex flex-col" x-show="notices.length > 0">
                        <div class="text-lg text-base opacity-60 tracking-wide text-lg mb-2">
                            <i class="fa-solid fa-bell mr-1"></i>
                            <div class="indicator">
                                <div class="place-items-center pr-5">系統通知</div>
                            </div>
                        </div>
                        <ul class="list overflow-y-auto max-h-[400px] lg:max-h-none">
                            <template x-for="(item, idx) in notices" :key="item.id">
                                <li class="py-2 relative">
                                    <button
                                        class="absolute cursor-pointer top-2 right-2 text-gray-400 hover:text-gray-600"
                                        @click="removeNotice(idx)"><i class="fa-solid fa-circle-xmark"></i></button>
                                    <div x-text="item.title"
                                        class="cursor-pointer bg-[#e5e3e3] dark:bg-[#555] rounded-[10px] w-full flex px-[17px] py-[10px] text-[#333] dark:text-[#eee]">
                                    </div>
                                </li>
                            </template>
                            <template x-if="loading4">
                                <template x-for="i in 3" :key="i">
                                    <div class="flex w-full flex-col gap-4 mb-0 mt-4">
                                        <div class="flex items-center gap-4">
                                            <div class="skeleton h-16 w-16 shrink-0"></div>
                                            <div class="flex flex-col gap-4 flex-1">
                                                <div class="skeleton h-5 w-100"></div>
                                                <div class="skeleton h-5 w-full"></div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </template>
                        </ul>
                    </div>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
@vite('resources/js/dashboard.js')
