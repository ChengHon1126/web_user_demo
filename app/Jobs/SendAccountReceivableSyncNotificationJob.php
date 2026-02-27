<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendAccountReceivableSyncNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private array $syncResults,
        private int $successCount,
        private int $failedCount
    ) {}

    public function handle(): void
    {
        Mail::send('emails.account-receivable-sync-notification', [
            'syncResults' => $this->syncResults,
            'successCount' => $this->successCount,
            'failedCount' => $this->failedCount,
            'syncTime' => now()->format('Y-m-d H:i:s')
        ], function ($message) {
            $message->to('love2082020@masada.com.tw')
                ->subject('[應收帳款同步通知] ' . now()->format('Y-m-d') . ' 執行結果');
        });
    }
}
