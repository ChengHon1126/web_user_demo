<?php

namespace App\Jobs;

use App\Mail\SendQCcheckAfter5DaysMessageMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendQCcheckAfter5DaysMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public $subject;
    public $data;
    public $to;
    public $cc;

    public function __construct($subject, $data, $to, $cc)
    {
        $this->subject = $subject;
        $this->data = $data;
        $this->to = $to;
        $this->cc = $cc;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {

        // 第5天起則系統通知逾期的清單與連結，發送至工務品保宋坤達、工務總部黃信昭、黃孟澤、邱鴻政以及各處工務處長與經理；會計部葉怡君、葉羽姍；
        Mail::to($this->to)
            ->cc($this->cc)
            ->send(new SendQCcheckAfter5DaysMessageMail($this->subject, $this->data));
    }
}
