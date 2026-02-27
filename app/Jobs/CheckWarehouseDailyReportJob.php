<?php

namespace App\Jobs;

use App\Mail\SendCheckWarehouseDailyReportMail;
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

class CheckWarehouseDailyReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public string $user_id;
    public array $request_arr;
    public int $hours;

    public string $send_name;
    public string $send_email;
    public array $send_cc_email = [];

    public function __construct(string $user_id, array $request_arr, int $hours)
    {
        $this->user_id     = $user_id;
        $this->request_arr = $request_arr;
        $this->hours       = $hours;

        // $account = DB::table('account')
        //     ->where('accountid', $this->user_id)
        //     ->select('email', 'name')
        //     ->first();
        $account = Account::where('accountid', $this->user_id)->first();

        if (!$account) {
            throw new Exception('Account not found: ' . $this->user_id);
        }

        $this->send_email = $account->email;
        $this->send_name  = $account->name;
    }

    public function handle(): void
    {
        $subject = '安裝/試車 日報超過 ' . $this->hours . ' 小時未填寫通知';

        $send_bcc_email = [
            // 'gary_chen@masada.com.tw',
            // 'owen@masada.com.tw',
            'it-02@masada.com.tw',
        ];

        // CC 規則
        if ($this->user_id === 'M0225') {
            $this->send_cc_email = ['love2082020@masada.com.tw'];
        } elseif ($this->user_id === 'M0100') {
            $this->send_cc_email = ['lee8088@masada.com.tw'];
        }

        $send_user_details = Account::where('accountid', $this->user_id)->first();

        try {
            $mail = Mail::to($this->send_email);

            if (!empty($this->send_cc_email)) {
                $mail->cc($this->send_cc_email);
            }

            $mail->bcc($send_bcc_email)
                ->send(new SendCheckWarehouseDailyReportMail(
                    $subject,
                    $send_user_details,
                    $this->request_arr
                ));
        } catch (Exception $e) {
            Log::error('CheckWarehouseDailyReportJob failed', [
                'user_id' => $this->user_id,
                'error'   => $e->getMessage(),
            ]);
        }
    }
}
