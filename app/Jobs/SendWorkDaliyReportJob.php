<?php
// app/Jobs/SendWorkDaliyReportJob.php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SendWorkDaliyReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $files;

    public function __construct($files)
    {
        $this->files = $files;
    }

    public function handle()
    {
        try {
            // 收件者列表
            $recipients = [
                'Jean.JC.Wang@tw.ey.com'
            ];
            $ccRecipients = [
                'skychen1002@masada.com.tw',
                'max@masada.com.tw',
                'mengtse.huang@masada.com.tw'
            ];
            // BCC 收件者
            $bccRecipients = [
                'lkmd555@masada.com.tw',
                // 可以添加更多 BCC 收件者
            ];
            // 寄信主旨
            $subject = '7~本月裝試機汰改日誌、工堪工進日誌、專案日誌報表';
            // 寄信
            Mail::send('emails.work-daily-report', [], function ($message) use ($recipients, $subject, $bccRecipients, $ccRecipients) {
                $message->to($recipients)
                    ->cc($ccRecipients)
                    ->bcc($bccRecipients)  // 🔧 支援多個 BCC
                    ->subject($subject);

                // 附加檔案
                foreach ($this->files as $file) {
                    if (file_exists($file)) {
                        $message->attach($file);
                    }
                }
            });

            // 清理臨時檔案
            foreach ($this->files as $file) {
                if (file_exists($file)) {
                    unlink($file);
                }
            }

            Log::info('工作日報表已成功寄送', ['files' => $this->files]);
        } catch (\Exception $e) {
            Log::error('工作日報表寄送失敗', [
                'error' => $e->getMessage(),
                'files' => $this->files
            ]);
            throw $e;
        }
    }
}
