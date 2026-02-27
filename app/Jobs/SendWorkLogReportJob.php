<?php
namespace App\Jobs;

use App\Traits\SendsFailureNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SendWorkLogReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, SendsFailureNotification;

    /**
     * Create a new job instance.
     */
    public $subject;
    public $data;
    public $email;

    public function __construct($subject, $data, $email)
    {
        $this->subject = $subject;
        $this->data = $data;
        $this->email = $email;
    }

    public function handle()
    {
        $logger = Log::channel('work_log_mail');
        try {
            // 收件者列表
            $recipients = [
                $this->email
            ];
            $ccRecipients = [
//                'skychen1002@masada.com.tw',
//                'max@masada.com.tw',
//                'mengtse.huang@masada.com.tw'
            ];
            $bccRecipients = [
                'it-2@masada.com.tw',
            ];
            // 寄信
            Mail::send('emails.work-log-report', ['datas' => $this->data], function ($message) use ($recipients, $bccRecipients, $ccRecipients) {
                $message->to($recipients)
                    ->cc($ccRecipients)
                    ->bcc($bccRecipients)
                    ->subject($this->subject);
            });

            // 記錄成功寄發的郵件清單
            $logger->info('尚未填寫人員日誌通知寄送成功', [
                'subject' => $this->subject,
                'recipients' => $recipients,
                'cc' => $ccRecipients,
                'bcc' => $bccRecipients,
                'sent_at' => now()->toDateTimeString(),
            ]);
        } catch (\Exception $e) {
            // 記錄失敗的郵件清單
            $logger->error('尚未填寫人員日誌通知寄送失敗', [
                'subject' => $this->subject,
                'recipients' => $recipients,
                'cc' => $ccRecipients,
                'bcc' => $bccRecipients,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'failed_at' => now()->toDateTimeString(),
            ]);

            $this->sendFailureNotification(
                exception: $e,
                jobName: '尚未填寫人員日誌通知寄送排程',
                email: $bccRecipients,
                subject: $this->subject,
                target: $this->email,
                logChannel: 'work_log_mail'
            );

            throw $e;
        }
    }
}
