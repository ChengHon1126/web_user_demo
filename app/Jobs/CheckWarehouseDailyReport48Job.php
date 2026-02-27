<?php

namespace App\Jobs;


use App\Mail\SendCheckWarehouseDailyReport48Mail;
use App\Models\WMS\Account;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;

class CheckWarehouseDailyReport48Job implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */

    public $request_arr;

    public function __construct($request_arr)
    {
        $this->request_arr = $request_arr;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {

        $subject = '安裝/試車 日報超過 48 小時未填寫通知';

        $this->send_email = [
            'xiaolun@masada.com.tw', // 蘇孝倫
            'sacol292002@masada.com.tw', // 林慧姍
            'zhang@masada.com.tw' // 詹總
        ];

        // 開發測試用
        // $this->send_email = [
        //     'gary_chen@masada.com.tw',
        //     'gkgarytw@gmail.com'
        // ];

        $send_bcc_email = [
            'it-02@masada.com.tw',
            'skychen1002@masada.com.tw',
        ];

        try {
            Mail::to($this->send_email)
                // ->cc($send_cc_email)
                ->bcc($send_bcc_email)
                ->send(new SendCheckWarehouseDailyReport48Mail(
                    $subject,
                    $this->request_arr
                ));
        } catch (Exception $e) {
            Log::info($e);
        }
    }
}
