<?php

namespace App\Exports;

use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class WorkDailyReportExport implements FromCollection, WithHeadings
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function collection()
    {
        // 🔧 直接返回已經格式化好的資料
        return collect($this->data);
    }

    public function headings(): array
    {
        return [
            '日期',
            '員工編號',
            '姓名',
            '部門名稱',
            '職稱',
            '作番號',
            '報表來源',
            '代碼',
            '工作項目',
            '工作時數'
        ];
    }
}
