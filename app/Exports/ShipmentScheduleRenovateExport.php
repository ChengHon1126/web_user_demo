<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

// class ShipmentScheduleExport implements FromView
class ShipmentScheduleRenovateExport implements WithMultipleSheets
{
    protected $datas;
    protected $summaryData;
    protected $months;


    public function __construct($datas, $summaryData, $months)
    {
        $this->datas = $datas;
        $this->summaryData = $summaryData;
        $this->months = $months;
    }

    public function sheets(): array
    {
        // 返回工作表，第一個是原本的工作表
        // dd($this->summaryData);
        // dd($this->months);
        return [
            0 => new ShipmentScheduleRenovateSheet($this->datas),  // 第一個工作表
            1 => new SummaryAndMonthsRenovateSheet($this->summaryData, $this->months),  // 第二個工作表
        ];
    }
}

class ShipmentScheduleRenovateSheet implements FromView
{
    protected $datas;

    public function __construct($datas)
    {
        $this->datas = $datas;
    }

    public function title(): string
    {
        return '作番大日程(汰改出貨預定表)'; // 設定第一個工作表名稱
    }

    public function view(): View
    {
        return view('exports.shipment_schedule_renovate', [
            'datas' => $this->datas,
        ]);
    }
}

class SummaryAndMonthsRenovateSheet implements FromView
{
    protected $summaryData;
    protected $months;

    public function __construct($summaryData, $months)
    {
        $this->summaryData = $summaryData;
        $this->months = $months;
    }

        public function title(): string
    {
        return '分析表'; // 設定第一個工作表名稱
    }


    public function view(): View
    {
        return view('exports.summary_and_months_renovate', [
            'summaryData' => $this->summaryData,
            'months' => $this->months,
        ]);
    }
}
