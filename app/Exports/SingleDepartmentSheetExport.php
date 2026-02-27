<?php

namespace App\Exports;

use App\Models\DepartmentBudget;
use App\Models\T8Department;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SingleDepartmentSheetExport implements
    FromCollection,
    WithTitle,
    WithHeadings,
    WithColumnFormatting,
    WithStyles,
    WithColumnWidths,
    ShouldAutoSize
{
    protected $deptId;
    protected $filters;

    public function __construct($deptId, $filters)
    {
        $this->deptId = $deptId;
        $this->filters = $filters;
    }

    public function collection()
    {
        $query = DepartmentBudget::with(['accountingSubject'])
            ->where('t8_department_id', $this->deptId);

        if (!empty($this->filters['year'])) {
            $query->where('year', $this->filters['year']);
        }

        $data = $query->get()->map(function ($item) {
            $months = [];
            $total = 0;

            for ($i = 1; $i <= 12; $i++) {
                $key = 'm' . str_pad($i, 2, '0', STR_PAD_LEFT);
                $val = $item->$key ?? 0;
                $months[$i] = (float)$val;
                $total += $val;
            }

            return [
                '科目名稱' => $item->accountingSubject->name ?? '',
                '科目代碼' => $item->accountingSubject->code ?? '',
                ...$months,
                '合計' => $total,
                '備註' => $item->remark,
            ];
        });

        // ✅ 加上「總合計」列
        if ($data->isNotEmpty()) {
            $sumRow = [
                '科目名稱' => '合計',
                '科目代碼' => '',
            ];

            for ($i = 0; $i < 12; $i++) {
                $sumRow[$i] = $data->sum($i);
            }

            $sumRow['合計'] = $data->sum('合計');
            $sumRow['備註'] = '';

            $data->push($sumRow);
        }

        return $data;
    }

    public function title(): string
    {
        return T8Department::where('dept_id', $this->deptId)->value('dept_name') ?? '未命名部門';
    }

    public function headings(): array
    {
        return [
            '科目名稱', '科目代碼',
            '1月', '2月', '3月', '4月', '5月', '6月',
            '7月', '8月', '9月', '10月', '11月', '12月',
            '合計', '備註',
        ];
    }

    public function columnFormats(): array
    {
        $format = '#,##0';
        return [
            'C' => $format, 'D' => $format, 'E' => $format, 'F' => $format,
            'G' => $format, 'H' => $format, 'I' => $format, 'J' => $format,
            'K' => $format, 'L' => $format, 'M' => $format, 'N' => $format,
            'O' => $format,
        ];
    }

    /** 欄寬設定 */
    public function columnWidths(): array
    {
        return [
            'A' => 20, // 科目名稱
            'B' => 10, // 科目代碼
            'C' => 10, 'D' => 10, 'E' => 10, 'F' => 10, 'G' => 10,
            'H' => 10, 'I' => 10, 'J' => 10, 'K' => 10, 'L' => 10,
            'M' => 10, 'N' => 10, 'O' => 10,
            'P' => 30, // 備註欄寬
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // 表頭
        $sheet->getStyle('A1:P1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 11],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN],
            ],
            'fill' => [
                'fillType' => 'solid',
                'startColor' => ['rgb' => 'E6F0FF'],
            ],
        ]);

        $lastRow = $sheet->getHighestRow();

        // 科目代碼置中
        $sheet->getStyle('B')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // 全表格邊框
        $sheet->getStyle("A1:P{$lastRow}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        // 合計列加粗
        $sheet->getStyle("A{$lastRow}:P{$lastRow}")->applyFromArray([
            'font' => ['bold' => true],
        ]);

        return [];
    }
}
