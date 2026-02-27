{{-- statistics.blade.php --}}

@php
    $stats = [];
    $deptTotals = [];

    $totalTasks = 0;
    $totalFinished = 0;

    foreach ($data as $row) {
        $user = $row['it_name'] ?? '未指定';
        $dept = $row['dept_name'] ?? '未指定部門';

        $stats[$user][$dept]['total'] = ($stats[$user][$dept]['total'] ?? 0) + 1;
        $deptTotals[$dept]['total'] = ($deptTotals[$dept]['total'] ?? 0) + 1;

        $totalTasks++;

        if (!empty($row['finish_time'])) {
            $stats[$user][$dept]['finished'] = ($stats[$user][$dept]['finished'] ?? 0) + 1;
            $deptTotals[$dept]['finished'] = ($deptTotals[$dept]['finished'] ?? 0) + 1;
            $totalFinished++;
        }
    }

    $totalRate = $totalTasks ? round(($totalFinished / $totalTasks) * 100, 1) : 0;

    // 依承辦人完成率排序（高 → 低）
    $sortedStats = collect($stats)
        ->map(function ($depts, $user) {
            $total = collect($depts)->sum('total');
            $finished = collect($depts)->sum('finished');
            $rate = $total ? $finished / $total : 0;

            return [
                'user' => $user,
                'depts' => $depts,
                'total' => $total,
                'finished' => $finished,
                'rate' => $rate,
            ];
        })
          ->sortByDesc(fn ($i) => [$i['rate'], $i['total']]); // 改排序依據

@endphp

<div class="bg-base-100 rounded-lg shadow-xl w-11/12 max-w-6xl mx-auto" wire:ignore>


    <div class="p-4 border-b sticky top-0 bg-base-100 z-10">
        <h3 class="text-xl font-bold">IT 完成率（展開顯示部門）</h3>
    </div>

    <div class="p-4 max-h-[70vh] overflow-y-auto overscroll-contain">
        <table class="table-auto w-full border border-gray-200 rounded-lg overflow-hidden">
            <thead class="bg-gray-100">
                <tr>
                    <th class="px-4 py-2 text-left">承辦人</th>
                    <th class="px-4 py-2 text-left">完成率</th>
                    <th class="px-4 py-2 text-left">完成數 / 總數</th>
                </tr>
            </thead>
            <tbody>

                {{-- 承辦人統計 --}}
                @foreach ($sortedStats as $item)
                    @php
                        $user = $item['user'];
                        $depts = $item['depts'];
                        $userTotal = $item['total'];
                        $userFinished = $item['finished'];
                        $rate = round($item['rate'] * 100, 1);
                    @endphp

                    {{-- 每個承辦人獨立 Alpine scope --}}
            <tbody x-data="{ open: false }">

                {{-- 主列 --}}
                <tr class="hover:bg-gray-50 cursor-pointer" @click="open = !open">
                    <td class="px-4 py-2 font-medium">{{ $user }}</td>
                    <td class="px-4 py-2 w-1/2">
                        <progress class="progress progress-success w-full" value="{{ $userFinished }}"
                            max="{{ $userTotal }}"></progress>
                        <span class="text-sm">{{ $rate }}%</span>
                    </td>
                    <td class="px-4 py-2">{{ $userFinished }} / {{ $userTotal }}</td>
                </tr>

                {{-- 部門明細 --}}
                <tr x-show="open" x-transition x-cloak class="bg-gray-50">
                    <td colspan="3" class="p-0">
                        <table class="table w-full">
                            <thead class="bg-gray-200">
                                <tr>
                                    <th class="px-2 py-1 text-left">部門</th>
                                    <th class="px-2 py-1 text-left">完成率</th>
                                    <th class="px-2 py-1 text-left">完成數 / 總數</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($depts as $dept => $d)
                                    @php
                                        $dTotal = $d['total'];
                                        $dFinished = $d['finished'] ?? 0;
                                        $dRate = $dTotal ? round(($dFinished / $dTotal) * 100, 1) : 0;
                                    @endphp
                                    <tr>
                                        <td class="px-2 py-1">{{ $dept }}</td>
                                        <td class="px-2 py-1 w-1/2">
                                            <progress class="progress progress-primary w-full"
                                                value="{{ $dFinished }}" max="{{ $dTotal }}"></progress>
                                            <span class="text-xs">{{ $dRate }}%</span>
                                        </td>
                                        <td class="px-2 py-1">{{ $dFinished }} / {{ $dTotal }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </td>
                </tr>

            </tbody>
            @endforeach

            {{-- 總完成率 --}}
            <tbody x-data="{ open: false }">
                <tr class="bg-gray-100 font-bold cursor-pointer hover:bg-gray-200" @click="open = !open">
                    <td class="px-4 py-2">總完成率</td>
                    <td class="px-4 py-2 w-1/2">
                        <progress class="progress progress-primary w-full" value="{{ $totalFinished }}"
                            max="{{ $totalTasks }}"></progress>
                        <span class="text-sm">{{ $totalRate }}%</span>
                    </td>
                    <td class="px-4 py-2">{{ $totalFinished }} / {{ $totalTasks }}</td>
                </tr>

                {{-- 總覽部門明細 --}}
                <tr x-show="open" x-transition x-cloak class="bg-gray-50">
                    <td colspan="3" class="p-0">
                        <table class="table w-full">
                            <thead class="bg-gray-200">
                                <tr>
                                    <th class="px-2 py-1 text-left">部門</th>
                                    <th class="px-2 py-1 text-left">完成率</th>
                                    <th class="px-2 py-1 text-left">完成數 / 總數</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($deptTotals as $dept => $d)
                                    @php
                                        $dTotal = $d['total'];
                                        $dFinished = $d['finished'] ?? 0;
                                        $dRate = $dTotal ? round(($dFinished / $dTotal) * 100, 1) : 0;
                                    @endphp
                                    <tr>
                                        <td class="px-2 py-1">{{ $dept }}</td>
                                        <td class="px-2 py-1 w-1/2">
                                            <progress class="progress progress-primary w-full"
                                                value="{{ $dFinished }}" max="{{ $dTotal }}"></progress>
                                            <span class="text-xs">{{ $dRate }}%</span>
                                        </td>
                                        <td class="px-2 py-1">{{ $dFinished }} / {{ $dTotal }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </td>
                </tr>
            </tbody>

            </tbody>
        </table>
    </div>
</div>
