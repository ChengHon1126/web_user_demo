<?php

namespace App\Traits;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

trait SendsFailureNotification
{
    /**
     * 寄送失敗通知
     *
     * @param \Exception $exception 例外物件
     * @param string $jobName 排程名稱
     * @param array $email 額外通知信箱
     * @param string|null $subject 主旨(選填)
     * @param string|null $target 目標(選填)
     * @param string $logChannel Log 頻道名稱
     * @return void
     */
    protected function sendFailureNotification(
        \Exception $exception,
        string $jobName,
        array $email = [],
        ?string $subject = null,
        ?string $target = null,
        string $logChannel = 'stack'
    ): void {
        try {
            // 必定寄送給 it-2
            $notificationEmails = array_unique(array_merge($email, ['it-2@masada.com.tw']));

            $errorData = [
                'job_name' => $jobName, // 排程名稱
                'subject' => $subject, // 主旨（選填）
                'target' => $target, // 目標（選填）
                'error_message' => $exception->getMessage(),
                'error_time' => now()->format('Y-m-d H:i:s'),
                'trace' => $exception->getTraceAsString(),
            ];

            // 測試環境加上標示
            $emailSubject = app()->environment('production')
                ? "[{$jobName}] 失敗通知"
                : "[測試環境][{$jobName}] 失敗通知";

            Mail::send('emails.mail-failure-notification', $errorData, function ($message) use ($emailSubject, $notificationEmails, $jobName) {
                $message->to($notificationEmails)
                    ->subject($emailSubject);
            });

            Log::channel($logChannel)->info('失敗通知已寄送', [
                'job_name' => $jobName,
                'notified' => $notificationEmails,
            ]);

        } catch (\Exception $e) {
            Log::channel($logChannel)->error('失敗通知寄送失敗', [
                'job_name' => $jobName,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
