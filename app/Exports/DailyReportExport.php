<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DailyReportExport implements FromCollection, WithHeadings, WithStyles, WithColumnWidths, WithEvents
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * 資料來源
     */
    public function collection()
    {
        return collect($this->data)->map(function ($row) {
            return [
                'status' => $row['status'] ?? '',
                'department' => $row['person']['com_department']['DeptName'] ?? '',
                'person_id' => $row['person']['com_group_person']['PersonId'] ?? '',
                'person_name' => $row['person']['com_group_person']['PersonName'] ?? '',
                'morning' => strip_tags($row['daily_report']['detail_morning'] ?? ''),
                'afternoon' => strip_tags($row['daily_report']['detail_afternoon'] ?? ''),
                'assistance' => strip_tags($row['daily_report']['assistance'] ?? ''),
            ];
        });
    }

    /**
     * 標題列
     */
    public function headings(): array
    {
        return [
            '狀態',
            '部門',
            '工號',
            '人員',
            '工作內容(上午)',
            '工作內容(下午)',
            '請求協助事項',
        ];
    }

    /**
     * ✅ 設定欄位寬度
     */
    public function columnWidths(): array
    {
        return [
            'A' => 7,  // 狀態
            'B' => 13,  // 部門
            'C' => 6,  // 工號
            'D' => 7,  // 人員
            'E' => 45,  // 上午工作
            'F' => 45,  // 下午工作
            'G' => 30,  // 請求協助事項
        ];
    }

    /**
     * ✅ 設定儲存格樣式
     */
    public function styles(Worksheet $sheet)
    {
        // ✅ 設定所有列的最小高度
        for ($i = 2; $i <= $sheet->getHighestRow(); $i++) {
            $sheet->getRowDimension($i)->setRowHeight(-1); // 自動高度
        }

        // ✅ 設定全域字體為標楷體 14pt
        $sheet->getParent()->getDefaultStyle()
            ->getFont()
            ->setName('標楷體')
            ->setSize(12);

        return [
            // 標題列
            1 => [
                'font' => [
                    'bold' => true,
                    'size' => 12,
                    'name' => '標楷體',
                    'color' => ['rgb' => 'FFFFFF']
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4472C4'],
                ],
            ],
            // ✅ 工作內容欄位
            'E:G' => [
                'alignment' => [
                    'wrapText' => true,
                    'vertical' => Alignment::VERTICAL_TOP,
                    'horizontal' => Alignment::HORIZONTAL_LEFT,
                ],
                'font' => [
                    'name' => '標楷體',
                    'size' => 12
                ],
            ],
            // ✅ 狀態/部門/工號/人員欄位置中
            'A:D' => [
                'alignment' => [
                    'wrapText' => true,
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'font' => [
                    'name' => '標楷體',
                    'size' => 12
                ],
            ],
        ];
    }

    /**
     * ✅ 註冊事件 - 根據狀態設定顏色
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $highestRow = $sheet->getHighestRow();
                // ✅ 設定列印方向為橫向
                $sheet->getPageSetup()
                    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);

                // ✅ 設定紙張大小為 A4
                $sheet->getPageSetup()
                    ->setPaperSize(PageSetup::PAPERSIZE_A4);

                // ✅ 設定邊界為窄邊界（單位：英吋）
                $sheet->getPageMargins()
                    ->setTop(0.5)      // 上邊界
                    ->setRight(0.5)    // 右邊界
                    ->setBottom(0.5)   // 下邊界
                    ->setLeft(0.5);    // 左邊界

                // ✅ 設定標題列（第1列）在每頁列印時重複顯示
                $sheet->getPageSetup()
                    ->setRowsToRepeatAtTopByStartAndEnd(1, 1);

                // ✅ 設定適應頁面寬度（可選，讓所有欄位顯示在一頁寬度內）
                $sheet->getPageSetup()
                    ->setFitToWidth(1)
                    ->setFitToHeight(0); // 0 表示高度不限制

                // ✅ 設定頁尾
                // &L = 左對齊, &C = 置中, &R = 右對齊
                // &P = 當前頁碼, &N = 總頁數, &D = 日期
                $sheet->getHeaderFooter()
                    ->setOddFooter(
                        '&L工作日誌報表' .          // 左側：標題
                        '&C第 &P 頁，共 &N 頁' .      // 中間：頁碼
                        '&R列印日期：&D'              // 右側：列印日期
                    );
                // ✅ 動態設定邊框範圍
                $sheet->getStyle("A1:G{$highestRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                            'color' => ['rgb' => 'CCCCCC'],
                        ],
                    ],
                ]);
                // ✅ 遍歷每一列,根據狀態設定文字顏色
                for ($row = 2; $row <= $highestRow; $row++) {
                    $statusCell = $sheet->getCell("A{$row}");
                    $status = $statusCell->getValue();

                    // ✅ 根據狀態設定文字顏色
                    $color = match ($status) {
                        '未填寫' => 'FF0000', // 紅色
                        '請假'   => 'FF8C00', // 橙色
                        '已填寫' => '008000', // 綠色
                        default  => '000000', // 黑色
                    };

                    // ✅ 設定文字顏色
                    $statusCell->getStyle()
                        ->getFont()
                        ->getColor()
                        ->setRGB($color);
                }
            },
        ];
    }
}
