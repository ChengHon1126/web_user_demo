<?php

namespace App\Console\Commands;


use App\Models\ScheduleJobLog; // 1.引用 log model
use Carbon\Carbon; // 日期處理
use Illuminate\Support\Facades\Mail; // 寄信
use App\Jobs\ContractExpireSendSignedJob;
use App\Jobs\ContractRenewalAlertJob;
use App\Mail\TestMail;
use App\Models\conMaintanceExamineApply;
// use App\Models\ContractMaintainSignedBack;
use App\Models\Flow;
use App\Models\Subflow;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\WMS\ContractBSignedBack;
use App\Models\WMS\Flow as WMSFlow;

class ContractExpirationCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'contract:contract-expiration-command';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '合約到期前通知:M0174';

    // 2.寄送成功失敗通知信收件者
    /**
     * Execute the console command.
     * 寄送通知信收件者(成功)
     * @return int
     * 
     */
    private  $recipientsSuccess = [
        // 'ericpeng@masada.com.tw', // Eric Peng
        'it-9@masada.com.tw', // 固定 寄送 IT 人員
    ];

    // 3.寄送失敗通知信收件者
    /**
     * Execute the console command.
     * 寄送通知信收件者(失敗)
     * @return int
     * 
     */
    private  $recipientsFail = [
        // 'ericpeng@masada.com.tw', // Eric Peng
        'it-2@masada.com.tw', // 固定 寄送 IT 人員
    ];
    // 暫存 log 訊息
    private  $logMessages = [];


    /**
     * Execute the console command.
     */
    public function handle()
    {

        try {
            // 4.建立 log
            $log = ScheduleJobLog::create([
                'job_key'    => $this->signature,
                'job_name'   => $this->description,
                'status'     => 'running',
                'started_at' => now(),
                'host'       => gethostname(),
                'created_by' => 'WMS', // 標示是 WMS/SCM 系統執行
            ]);

            // 測試錯誤跳出
            // throw new \Exception('測試同步失敗的例外');
            $contractsEndingIn60Days = ContractBSignedBack::with(['new_contractor', 'old_contractor'])
                ->select(
                    'contract_b_signed_back.contract_no',
                    'contract_b_signed_back.salesperson',
                    'contract_b_signed_back.new_salesperson',
                    'contract_b_signed_back.company',
                    'contract_b_signed_back.contract_end_date',
                    'contract_b_signed_back.id',
                    'account.email as email'
                )
                ->leftJoin('account', 'contract_b_signed_back.salesperson', '=', 'account.accountid')
                ->where(function ($query) {
                    $query->where('contract_end_date', '=', now()->addDays(60)->format('Y-m-d'))
                        ->orWhere('contract_end_date', '=', now()->addDays(30)->format('Y-m-d'))
                        ->orWhere('contract_end_date', '<=', now()->addDays(7)->format('Y-m-d'));
                })
                ->where('loss', '!=', 1)
                ->where('contract_end_date', '>=', now())
                ->get()
                ->reject(function ($contract) {
                    return ContractBSignedBack::where('contract_no', $this->incrementContractNumber($contract['contract_no']))->whereNull('invalid')->exists();
                })
                ->reject(function ($contract) {
                    return WMSFlow::where('form_id', $contract['id'])->where('flow_id', 'rcm01')->where('flow_code', '!=', 'Z')->exists();
                });

            // Log::info($contractsEndingIn60Days->count());
            // return;
            // $form_key = DB::select("SELECT appwms.nextval('form_key') AS form_key");

            if ($contractsEndingIn60Days->count() > 0) {
                foreach ($contractsEndingIn60Days as $contract) {
                    try {
                        //發送待簽
                        // $form_key = DB::select("SELECT appwms.nextval('form_key') AS form_key")[0]->form_key;
                        // $current_assigner = "";
                        // if (empty($contract->new_contractor)) {
                        //     $current_assigner = $contract->old_contractor->accounttype == 'X' ? $contract->old_contractor->manager_t8 : $contract->old_contractor->accountid;
                        // } else {
                        //     $current_assigner = $contract->new_contractor->accounttype == 'X' ? $contract->new_contractor->manager_t8 : $contract->new_contractor->accountid;
                        // }

                        // //發送待簽的job
                        // ContractExpireSendSignedJob::dispatch($contract->id, $form_key, $current_assigner);
                        $toSalesperson = $contract->new_salesperson ? $contract->new_contractor->accountid . $contract->new_contractor->name : $contract->old_contractor->accountid . $contract->old_contractor->name;
                        $result = [
                            'salesperson' => $toSalesperson,
                            'company' => $contract->company,
                            'contract_no' => $contract->contract_no,
                            'email' => $contract->new_salesperson ? $contract->new_contractor->email : $contract->old_contractor->email,
                            'contract_end_date' => $contract->contract_end_date
                        ];


                        //發送mail的job
                        // ContractRenewalAlertJob::dispatch($result);
                        // s送合約到期通知信
                        Mail::raw(
                            "合約到期提醒\n\n" .
                                "公司：{$result['company']}\n" .
                                "合約編號：{$result['contract_no']}\n" .
                                "到期日：{$result['contract_end_date']}\n\n" .
                                "請儘速處理，謝謝。",
                            function ($message) use ($result) {
                                $message->to($result['email'])
                                    ->cc('esle0214@masada.com.tw')
                                    ->subject('【合約到期提醒】' . $result['company']);
                            }
                        );
                    } catch (Exception $e) {
                        Log::info($e);
                        session()->flash('error', "Message could not be sent. Mailer Error");
                    }
                }
            }



            $this->info('合約到期通知-完成');
            $this->logMessages[] = '合約到期通知-完成';
            // 5.成功更新 log
            $logMessages = implode("\n", $this->logMessages);
            $log->update([
                'status'      => 'success',
                'finished_at' => now(),
            ]);

            // 6.寄送成功通知信
            $subject = sprintf(
                '%s 合約到期通知-成功',
                Carbon::today()->format('Y-m-d')
            );

            // 成功通知
            Mail::send(
                'emails.job-log',
                [
                    'data'    => $logMessages, // 或錯誤訊息字串
                    'subject' => $subject, // 郵件主旨
                    'status'  => 'success', // 狀態
                ],
                function ($msg) use ($subject) {
                    $msg->to($this->recipientsSuccess)
                        ->subject($subject);
                }
            );
        } catch (Exception $e) {
            $subject = sprintf(
                '%s 合約到期通知-失敗',
                Carbon::today()->format('Y-m-d'),
            );

            // 7.失敗更新 log
            $log->update([
                'status'      => 'failed',
                'finished_at' => now(),
                'exception'   => $e->getMessage(),
                'handle_status' => 'pending', // 失敗待處理
            ]);

            // 8.失敗通知
            Mail::send(
                'emails.job-log',
                [
                    'data'    => "ERROR: " . $e->getMessage(), // 或錯誤訊息字串
                    'subject' => $subject, // 郵件主旨
                    'status'  => 'failed', // 狀態
                ],
                function ($msg) use ($subject) {
                    $msg->to($this->recipientsFail)
                        ->subject($subject);
                }
            );
        }
    }
    public function incrementContractNumber($contractNumber)
    {
        if (strpos($contractNumber, '-') !== false) {
            list($base, $suffix) = explode('-', $contractNumber);
            $newSuffix = (int)$suffix + 1;
        } else {
            // 如果沒有 '-'，則新增 '-1'
            $base = $contractNumber;
            $newSuffix = 1;
        }
        return $base . '-' . $newSuffix;
    }
}
