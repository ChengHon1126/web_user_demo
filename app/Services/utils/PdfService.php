<?php

namespace App\Services\utils;

use Illuminate\Support\Facades\Storage;
use Spatie\Browsershot\Browsershot;

class PdfService
{
    public function convertExcelToPdf(
        string $excelPath,
        string $outputDir,
        string $filename,
        string $orientation = 'portrait'
    ): string {
        // 使用 LibreOffice 轉換 Excel 為 PDF
        $fullExcelPath = Storage::path($excelPath);
        $outputPath = Storage::path($outputDir);

        exec("libreoffice --headless --convert-to pdf --outdir {$outputPath} {$fullExcelPath}");

        $pdfFilename = str_replace('.xlsx', '.pdf', basename($excelPath));
        $generatedPdfPath = "{$outputDir}/{$pdfFilename}";

        // 重新命名為指定檔名
        $finalPath = "{$outputDir}/{$filename}";
        Storage::move($generatedPdfPath, $finalPath);

        return $finalPath;
    }

    public function generateFromHtml(
        string $html,
        string $outputPath,
        array $options = []
    ): string {
        $fullPath = Storage::path($outputPath);

        Browsershot::html($html)
            ->format($options['format'] ?? 'A4')
            ->orientation($options['orientation'] ?? 'portrait')
            ->margins(0, 0, 0, 0)
            ->save($fullPath);

        return $outputPath;
    }

    public function mergePdfs(array $pdfs, string $outputPath): string
    {
        // 使用 PDFtk 或 PyPDF2 合併 PDF
        $pdfPaths = array_map(fn($pdf) => Storage::path($pdf), $pdfs);
        $outputFullPath = Storage::path($outputPath);

        $command = 'pdftk ' . implode(' ', $pdfPaths) . " cat output {$outputFullPath}";
        exec($command);

        return $outputPath;
    }
}
