<?php

namespace App\Jobs;

use App\Mail\SendDailyReportMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendDailyReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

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

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Log::info($this->data);
        // Mail::to(['lkmd555@masada.com.tw'])->send(new SendDailyReportMail($this->subject, $this->data));
        Mail::to($this->email)
            // ->bcc(['lkmd555@masada.com.tw'])
            ->send(new SendDailyReportMail($this->subject, $this->data));
    }
}
