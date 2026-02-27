<?php

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

if (!function_exists('formatT8Date')) {
    function formatT8Date(string $date): string
    {
        if (preg_match('/^\d{8}$/', $date)) {
            return \Carbon\Carbon::createFromFormat('Ymd', $date, 'Asia/Taipei')->addHours(8)->format('Y-m-d');
        }
        // 這裡也指定時區，並加 8 小時
        return \Carbon\Carbon::parse($date, 'Asia/Taipei')->addHours(8)->format('Y-m-d H:i');
    }
}

if (!function_exists('getBonusDateRange')) {
    /**
     * 根據月份參數計算獎金統計日期區間
     * 規則：上個月26號 到 本月25號
     * 
     * @param string|null $month 格式 'YYYY-MM'
     * @param Request|null $request
     * @return array [$start, $end]
     */
    function getBonusDateRange(?string $month = null): array
    {
        if (!$month) {
            $month = Carbon::now('Asia/Taipei')->format('Y-m');
        }
        $currentMonth = Carbon::createFromFormat('Y-m', $month)->startOfMonth();

        // 上個月26號
        $start = $currentMonth->copy()->subMonth()->day(26)->format('Y-m-d');

        // 本月25號
        $end = $currentMonth->day(25)->format('Y-m-d');

        return [$start, $end];
    }
}
