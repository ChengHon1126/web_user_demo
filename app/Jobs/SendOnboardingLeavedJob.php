<?php

namespace App\Jobs;

use App\Mail\SendLeavedPersonMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class SendOnboardingLeavedJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public $files;

    public function __construct($files)
    {
        $this->files = $files;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $files = $this->files;
        $subject = '7~本月入職、請假人員名單';
        $body = '您好，請參閱附件檔案，內含各月份入職、請假人員名單。';

        Mail::to('max@masada.com.tw')
            ->cc('skychen1002@masada.com.tw')
            ->bcc(['lkmd555@masada.com.tw'])
            ->send(new SendLeavedPersonMail($subject, $body, $files));

        foreach ($this->files as $file) {
            if (file_exists($file)) {
                // unlink($file); // 或 
                Storage::delete(str_replace(storage_path('app/'), '', $file));
            }
        }
    }
}
