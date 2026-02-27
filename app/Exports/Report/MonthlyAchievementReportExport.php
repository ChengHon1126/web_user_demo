<?php

namespace App\Exports\Report;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class MonthlyAchievementReportExport implements FromCollection, WithHeadings, WithStyles, WithColumnWidths, WithEvents
{
    protected $reportData;
    protected $startYearMonth;
    protected $endYearMonth;
    protected $months;

    public function __construct($reportData, $startYearMonth, $endYearMonth, $months)
    {
        $this->reportData = $reportData;
        $this->startYearMonth = $startYearMonth;
        $this->endYearMonth = $endYearMonth;
        $this->months = $months;
    }

    public function collection()
    {
        $rows = [];
        
        foreach ($this->reportData as $region => $data) {
            // 單月目標數
            $targetRow = [$region, '單月目標數'];
            foreach ($this->months as $monthInfo) {
                $key = $monthInfo['label'];
                $value = $data['單月目標數'][$key] ?? 0;
                $targetRow[] = $value ?: 0; // 確保 null 或空值顯示為 0
            }
            $rows[] = $targetRow;
            
            // 單月完成數
            $completedRow = ['', '單月完成數'];
            foreach ($this->months as $monthInfo) {
                $key = $monthInfo['label'];
                $value = $data['單月完成數'][$key] ?? 0;
                $completedRow[] = $value ?: 0; // 確保 null 或空值顯示為 0
            }
            $rows[] = $completedRow;
            
            // 單月達成率
            $rateRow = ['', '單月達成率'];
            foreach ($this->months as $monthInfo) {
                $key = $monthInfo['label'];
                // 提取百分比數字並轉換為小數
                $rateStr = $data['單月達成率'][$key] ?? '0%';
                $rateValue = floatval(str_replace('%', '', $rateStr)) / 100;
                $rateRow[] = $rateValue ?: 0; // 確保 null 或空值顯示為 0
            }
            $rows[] = $rateRow;
        }
        
        return collect($rows);
    }

    public function headings(): array
    {
        $headings = ['區域', '統計項目'];
        
        foreach ($this->months as $monthInfo) {
            $headings[] = $monthInfo['month'] . '月';
        }
        
        return $headings;
    }

    public function styles(Worksheet $sheet)
    {
        $columnCount = 2 + count($this->months); // 區域 + 統計項目 + 月份數
        $lastColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnCount);
        
        // 標題列樣式
        $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
            'font' => [
                'bold' => true,
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F2F2F2'],
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ]);
        
        // 所有儲存格置中
        $lastRow = $sheet->getHighestRow();
        $sheet->getStyle('A1:' . $lastColumn . $lastRow)->applyFromArray([
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['rgb' => 'CCCCCC'],
                ],
            ],
        ]);
        
        // 區域名稱列加粗和背景色
        for ($row = 2; $row <= $lastRow; $row += 3) {
            $sheet->getStyle('A' . $row)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E0F7FA'],
                ],
            ]);
            
            // 合併區域名稱的三行
            $sheet->mergeCells('A' . $row . ':A' . ($row + 2));
        }
        
        // 統計項目列左對齊
        $sheet->getStyle('B2:B' . $lastRow)->applyFromArray([
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT,
            ],
        ]);
        
        // 達成率行套用百分比格式
        for ($row = 4; $row <= $lastRow; $row += 3) {
            $sheet->getStyle('C' . $row . ':' . $lastColumn . $row)
                ->getNumberFormat()
                ->setFormatCode(NumberFormat::FORMAT_PERCENTAGE_00);
        }
        
        // 一般數字格式（千分位）
        for ($row = 2; $row <= $lastRow; $row++) {
            if (($row - 2) % 3 !== 2) { // 不是達成率行
                $sheet->getStyle('C' . $row . ':' . $lastColumn . $row)
                    ->getNumberFormat()
                    ->setFormatCode('#,##0');
            }
        }
        
        // Stripe 樣式：每三行一組
        for ($row = 2; $row <= $lastRow; $row += 6) {
            $sheet->getStyle('A' . $row . ':' . $lastColumn . ($row + 2))->applyFromArray([
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'F9F9F9'],
                ],
            ]);
        }
        
        return [];
    }

    public function columnWidths(): array
    {
        $widths = [
            'A' => 12,
            'B' => 18,
        ];
        
        // 動態設定月份欄位寬度
        $columnIndex = 3;
        foreach ($this->months as $monthInfo) {
            $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnIndex);
            $widths[$columnLetter] = 12;
            $columnIndex++;
        }
        
        return $widths;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = $sheet->getHighestRow();
                $columnCount = 2 + count($this->months);
                $lastColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnCount);
                
                // 遍歷所有資料儲存格（從第2行開始，跳過標題）
                for ($row = 2; $row <= $lastRow; $row++) {
                    for ($col = 3; $col <= $columnCount; $col++) { // 從第3欄開始（C欄，數值欄位）
                        $cellCoordinate = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col) . $row;
                        $cell = $sheet->getCell($cellCoordinate);
                        
                        // 如果儲存格是空的或值為空字串，設定為 0
                        if ($cell->getValue() === null || $cell->getValue() === '') {
                            $cell->setValueExplicit(0, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
                        }
                    }
                }
            },
        ];
    }
}
