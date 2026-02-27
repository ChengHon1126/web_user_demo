<?php

namespace App\Exports\Report;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CollectionAttemptsExport implements FromCollection, WithHeadings, WithStyles, WithColumnWidths
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function collection()
    {
        return $this->data->map(function ($item) {
            return [
                $item->單據編號,
                $item->客戶名稱,
                $item->營業員,
                $item->區域,
                $item->作番號,
                $item->款別,
                $item->應收日期,
                $item->應收金額 ?? '0', // 強制顯示 0
                $item->已收日期,
                $item->已收金額 === null || $item->已收金額 === '' ? '0' : $item->已收金額,
                $item->催收金額 ?? '0',
                $item->催收次數 === 0 ? '0' : $item->催收次數, // 明確轉成 '0'
            ];
        });
    }

    public function headings(): array
    {
        return [
            '單據編號',
            '客戶名稱',
            '營業員',
            '區域',
            '作番號',
            '款別',
            '應收日期',
            '應收金額',
            '已收日期',
            '已收金額',
            '催收金額',
            '催收次數',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
            'H' => ['numberFormat' => ['formatCode' => '#,##0']],
            'J:L' => ['numberFormat' => ['formatCode' => '#,##0']],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 12, // 單據編號
            'B' => 24, // 客戶名稱
            'C' => 8, // 營業員
            'D' => 6, // 區域
            'E' => 12, // 作番號
            'F' => 12, // 款別
            'G' => 12, // 應收日期
            'H' => 12, // 應收金額
            'I' => 12, // 已收日期
            'J' => 12,  // 已收金額
            'K' => 12,  // 催收金額
            'L' => 12,  // 催收次數
        ];
    }
}
