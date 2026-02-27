<?php
namespace App\Jobs;

use App\Mail\SendWorkLogLeaderReportMail;
use App\Services\utils\PdfService;
use App\Traits\SendsFailureNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SendWorkLogLeaderReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, SendsFailureNotification;

    public function __construct(
        public string $targetDate,
        public string $excelPath
    ){ }

    public function handle()
    {
        $logger = Log::channel('work_log_mail');
        // 收件者列表
        $recipients = [
            'm0112@masada.com.tw',
            'love2082020@masada.com.tw',
        ];
        $ccRecipients = [];
        $bccRecipients = [
            'it-2@masada.com.tw',
        ];
        try {
            // 1. 下載日報 Excel（從 Controller API 取得）
            $dailyReportPath = $this->excelPath;

            // 2. 合併封面與日報
//            $mergedPath = $this->mergeExcelWithCover($dailyReportPath);


            Mail::to($recipients)->send(
                new SendWorkLogLeaderReportMail($this->targetDate, $dailyReportPath)
            );

            // 清理臨時檔案
            Storage::disk('local')->delete($dailyReportPath);
//            Storage::disk('local')->delete($mergedPath);
            // 記錄成功寄發的郵件清單
            $logger->info('寄送未填寫人員工作日誌報表（主管）給董事長秘書-成功', [
                'subject' => $this->targetDate.'人員工作日報(主管)',
                'recipients' => $recipients,
                'cc' => $ccRecipients,
                'bcc' => $bccRecipients,
                'sent_at' => now()->toDateTimeString(),
            ]);
        } catch (\Exception $e) {
            // 記錄失敗的郵件清單
            $logger->error('寄送未填寫人員工作日誌報表（主管）給董事長秘書-失敗', [
                'subject' => $this->targetDate.'人員工作日報(主管)',
                'recipients' => $recipients,
                'cc' => $ccRecipients,
                'bcc' => $bccRecipients,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'failed_at' => now()->toDateTimeString(),
            ]);

            $this->sendFailureNotification(
                exception: $e,
                jobName: '寄送未填寫人員工作日誌報表（主管）給董事長秘書-排程',
                email: $bccRecipients,
                subject: $this->targetDate.'人員工作日報(主管)',
                logChannel: 'work_log_mail'
            );

            throw $e;
        }
    }
    private function mergeExcelWithCover(string $dailyReportPath): string
    {
        $fileName = basename($dailyReportPath);
        $safeDailyPath = storage_path('app/tmp/' . $fileName);
        $coverPath = storage_path('app/templates/leader_report_cover.xlsx');

        $coverSpreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($coverPath);
        $coverSheet = $coverSpreadsheet->getSheet(0);
        $coverSheet->setCellValue('A1', $this->targetDate . ' 主管日報');

        $dailySpreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($safeDailyPath);

        $logger = Log::channel('work_log_mail');

        // ✅ 正確做法:使用 addExternalSheet()
        foreach ($dailySpreadsheet->getAllSheets() as $index => $sheet) {
            try {
                // ✅ 處理工作表名稱
                $originalTitle = $sheet->getTitle();
                $newTitle = mb_substr($originalTitle, 0, 31);

                // ✅ 使用 addExternalSheet() 跨 Spreadsheet 複製
                $clonedSheet = clone $sheet;
                $clonedSheet->setTitle($newTitle);
                $coverSpreadsheet->addExternalSheet($clonedSheet);

                $logger->info("成功複製工作表 {$index}: {$originalTitle}");

            } catch (\Exception $e) {
                $logger->error("複製工作表失敗", [
                    'index' => $index,
                    'title' => $sheet->getTitle(),
                    'error' => $e->getMessage(),
                ]);
                throw $e;
            }
        }

        $mergedFileName = 'leader_report_merged_' . $this->targetDate . '.xlsx';
        $mergedPath = storage_path('app/tmp/' . $mergedFileName);

        // ✅ 在儲存前斷開 $dailySpreadsheet 的引用
        $dailySpreadsheet->disconnectWorksheets();
        unset($dailySpreadsheet);

        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($coverSpreadsheet, 'Xlsx');
        $writer->save($mergedPath);

        return $mergedPath;
    }

}
