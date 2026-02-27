<?php

namespace App\Exports\Report;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class TwoWeeksReportExport implements FromCollection, WithHeadings, WithStyles, WithColumnWidths, WithEvents
{
    protected $reportData;
    protected $yearMonth;
    protected $periodLabel;

    public function __construct($reportData, $yearMonth, $periodLabel)
    {
        $this->reportData = $reportData;
        $this->yearMonth = $yearMonth;
        $this->periodLabel = $periodLabel;
    }

    public function collection()
    {
        $rows = [];
        
        foreach ($this->reportData as $region => $data) {
            // 跳過總計行（特殊處理）
            if ($region === '總計') {
                continue;
            }
            
            // 前期累計
            $previousRow = [$region, '前期累計'];
            $previousRow[] = $data['前期累計']['a_qty'] ?? 0;
            $previousRow[] = $data['前期累計']['a_amount'] ?? 0;
            $previousRow[] = $data['前期累計']['b_qty'] ?? 0;
            $previousRow[] = $data['前期累計']['b_amount'] ?? 0;
            $previousRow[] = $data['前期累計']['total_qty'] ?? 0;
            $previousRow[] = $data['前期累計']['total_amount'] ?? 0;
            $previousRow[] = $data['前期累計']['vip_qty'] ?? 0;
            $previousRow[] = $data['前期累計']['vip_amount'] ?? 0;
            $rows[] = $previousRow;
            
            // 本次統計
            $currentRow = ['', '本次統計'];
            $currentRow[] = $data['本次統計']['a_qty'] ?? 0;
            $currentRow[] = $data['本次統計']['a_amount'] ?? 0;
            $currentRow[] = $data['本次統計']['b_qty'] ?? 0;
            $currentRow[] = $data['本次統計']['b_amount'] ?? 0;
            $currentRow[] = $data['本次統計']['total_qty'] ?? 0;
            $currentRow[] = $data['本次統計']['total_amount'] ?? 0;
            $currentRow[] = $data['本次統計']['vip_qty'] ?? 0;
            $currentRow[] = $data['本次統計']['vip_amount'] ?? 0;
            $rows[] = $currentRow;
            
            // 成長率（轉換為小數格式，Excel 會用百分比顯示）
            $rateRow = ['', '成長率'];
            $rateRow[] = isset($data['成長率']['a_qty']) ? $data['成長率']['a_qty'] / 100 : 0;
            $rateRow[] = isset($data['成長率']['a_amount']) ? $data['成長率']['a_amount'] / 100 : 0;
            $rateRow[] = isset($data['成長率']['b_qty']) ? $data['成長率']['b_qty'] / 100 : 0;
            $rateRow[] = isset($data['成長率']['b_amount']) ? $data['成長率']['b_amount'] / 100 : 0;
            $rateRow[] = isset($data['成長率']['total_qty']) ? $data['成長率']['total_qty'] / 100 : 0;
            $rateRow[] = isset($data['成長率']['total_amount']) ? $data['成長率']['total_amount'] / 100 : 0;
            $rateRow[] = isset($data['成長率']['vip_qty']) ? $data['成長率']['vip_qty'] / 100 : 0;
            $rateRow[] = isset($data['成長率']['vip_amount']) ? $data['成長率']['vip_amount'] / 100 : 0;
            $rows[] = $rateRow;
        }
        
        return collect($rows);
    }

    public function headings(): array
    {
        return [
            '區域',
            '統計期間',
            'A級台量',
            'A級總金額',
            'B級台量',
            'B級總金額',
            '總台量合計',
            '總金額合計',
            'VIP級台量',
            'VIP級總金額'
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = $sheet->getHighestRow();
        
        // 標題列樣式
        $sheet->getStyle('A1:J1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 12,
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
        
        // 所有儲存格置中並加框線
        $sheet->getStyle('A1:J' . $lastRow)->applyFromArray([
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
        
        // 區域名稱列加粗和背景色，並合併三行
        for ($row = 2; $row <= $lastRow - 1; $row += 3) {
            // 區域名稱加粗和背景色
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
        
        // 成長率行套用百分比格式（兩位小數）
        for ($row = 2; $row <= $lastRow; $row++) {
            if (($row - 2) % 3 === 2) { // 成長率行（每3行的第3行）
                $sheet->getStyle('C' . $row . ':J' . $row)
                    ->getNumberFormat()
                    ->setFormatCode('0.00%');
            } else { // 前期累計和本次統計行（千分位）
                $sheet->getStyle('C' . $row . ':J' . $row)
                    ->getNumberFormat()
                    ->setFormatCode('#,##0');
            }
        }
        
        // 本次統計行背景色（淺藍色）
        for ($row = 3; $row <= $lastRow - 1; $row += 3) {
            $sheet->getStyle('A' . $row . ':J' . $row)->applyFromArray([
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E3F2FD'],
                ],
                'font' => ['bold' => true],
            ]);
        }
        
        // Stripe 樣式：每三行一組交替背景色
        $areaCount = (count($this->reportData) - 2); // 扣除合計和總計
        for ($i = 0; $i < $areaCount; $i++) {
            if ($i % 2 === 1) { // 奇數組使用淺灰背景
                $startRow = 2 + ($i * 3);
                $sheet->getStyle('A' . $startRow . ':J' . ($startRow + 2))->applyFromArray([
                    'fill' => [
                        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'F9F9F9'],
                    ],
                ]);
                
                // 本次統計行保持藍色，但稍微調整
                $sheet->getStyle('A' . ($startRow + 1) . ':J' . ($startRow + 1))->applyFromArray([
                    'fill' => [
                        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'E3F2FD'],
                    ],
                ]);
            }
        }
        
        // 合計行特殊樣式（淺黃色）
        $lastAreaRow = 2 + ($areaCount * 3);
        
        if (isset($this->reportData['合計'])) {
            // 合計的三行
            for ($i = 0; $i < 3; $i++) {
                $row = $lastAreaRow + $i;
                $sheet->getStyle('A' . $row . ':J' . $row)->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => [
                        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FFF9C4'],
                    ],
                ]);
            }
            
            // 合併合計的區域欄位
            $sheet->mergeCells('A' . $lastAreaRow . ':A' . ($lastAreaRow + 2));
        }
        
        return [];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 12,  // 區域
            'B' => 15,  // 統計期間
            'C' => 12,  // A級台量
            'D' => 15,  // A級總金額
            'E' => 12,  // B級台量
            'F' => 15,  // B級總金額
            'G' => 15,  // 總台量合計
            'H' => 15,  // 總金額合計
            'I' => 12,  // VIP級台量
            'J' => 15,  // VIP級總金額
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = $sheet->getHighestRow();
                
                // 確保所有空值顯示為 0
                for ($row = 2; $row <= $lastRow; $row++) {
                    for ($col = 3; $col <= 10; $col++) { // C 到 J 欄
                        $cellCoordinate = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col) . $row;
                        $cell = $sheet->getCell($cellCoordinate);
                        
                        if ($cell->getValue() === null || $cell->getValue() === '') {
                            $cell->setValueExplicit(0, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
                        }
                    }
                }
            },
        ];
    }
}
