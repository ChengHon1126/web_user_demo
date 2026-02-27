<?php

namespace App\Jobs;

use App\Mail\NoMaintenanceLastMonthMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NoMaintenanceLastMonthJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $group;
    public $email;

    public $subject;
    /**
     * Create a new job instance.
     */
    public function __construct($group, $email, $subject)
    {
        $this->group = $group;
        $this->email = $email;
        $this->subject = $subject;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $subject = $this->subject;
        Log::info($this->email);

        if ($this->email != '') {
            Mail::to($this->email)->bcc(['lkmd555@masada.com.tw'])->send(new NoMaintenanceLastMonthMail($subject, $this->group));
        }
    }
}
