<?php

namespace App\Jobs;

use App\Mail\SendCheckLicenseDateAndCompleteYearMail;
use App\Mail\SendCheckNotMaintainedScheduleMail;
use App\Mail\SendErrorJobMail;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class CheckNotMaintainedScheduleJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public $email;
    public $data;
    public $user_id;

    public $tries = 3;
    public $backoff = [1, 5, 10];
    public function __construct($key, $request)
    {
        $this->user_id = $key;
        $this->email = $request['email'];
        $this->data = $request['data'];
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $subject = '當月尚未保養案場(' . $this->user_id . ')';
        $toUsers = $this->email;
        try {
            Mail::to($this->email)->bcc(['lkmd555@masada.com.tw',])->send(new SendCheckNotMaintainedScheduleMail(
                $subject,
                $this->data
            ));
        } catch (Exception $e) {
            Log::info($e);
        }
    }

    public function failed(Throwable $exception)
    {
        Mail::to(['lkmd555@masada.com.tw'])->send(new SendErrorJobMail('當月尚未保養案場job，發信送失敗'));
    }
}
