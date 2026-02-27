<?php

namespace App\Console\Commands;

use App\Models\ScheduleJobLog; // 1.引用 log model
use Carbon\Carbon; // 日期處理
use Illuminate\Support\Facades\Mail; // 寄信
use App\Jobs\DeadlineManagementWmsJob;
use App\Models\BPM\SysOrgElement;
use App\Models\BPM\SysOrgPostPerson;
use App\Models\BPM\Workitem;
use App\Models\WMS\DepartT8;
use App\Models\WMS\Flow;
use App\Models\Subplot;
use App\Models\T8\T8ComDepartment;
use App\Models\WMS\Account;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class DeadlineManagementFromWmsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:deadline-management-from-wms-command';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '【期限管理系統】直屬員工待簽資料未完成通知';

    /**
     * Execute the console command.
     */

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

            $flows = Flow::currentFlow()
                ->leftJoin(DB::raw('(
                 SELECT sf1.*
                 FROM subflow sf1
                 WHERE (sf1.form_key, sf1.update_date, sf1.seq) IN (
                     SELECT sf2.form_key, sf2.update_date, MAX(sf2.seq)
                     FROM subflow sf2
                     WHERE (sf2.form_key, sf2.update_date) IN (
                         SELECT sf3.form_key, MAX(sf3.update_date)
                         FROM subflow sf3
                         GROUP BY sf3.form_key
                     )
                     GROUP BY sf2.form_key, sf2.update_date
                 )
             ) as latest_subflow'), function ($join) {
                    $join->on('flow.form_key', '=', 'latest_subflow.form_key');
                })
                ->leftJoin('account', 'latest_subflow.current_assigner', '=', 'account.accountid')
                ->where('latest_subflow.current_assigner', '<>', '00000')
                ->where('latest_subflow.current_assigner', '<>', '')
                ->whereIn('account.accounttype', ['M', 'B', 'D', 'E', 'W'])
                ->select('flow.*', 'latest_subflow.current_assigner', 'latest_subflow.create_date', 'latest_subflow.update_date', 'latest_subflow.seq', 'account.name', 'account.accountid', 'account.depart_t8', 'account.email')
                ->get();


            $wws01_aTof_flows = Flow::wssAToFFlow()
                ->leftJoin(DB::raw('(SELECT * FROM subflow WHERE (form_key, seq) IN (SELECT form_key, MAX(seq) FROM subflow GROUP BY form_key)) as subflow'), 'flow.form_key', '=', 'subflow.form_key')
                ->leftJoin('account', 'subflow.current_assigner', '=', 'account.accountid')
                ->where('subflow.current_assigner', '<>', '00000')
                ->where('subflow.current_assigner', '<>', '')
                ->whereIn('account.accounttype', ['M', 'B', 'D', 'E', 'W'])
                ->select('flow.*', 'subflow.current_assigner', 'subflow.create_date', 'subflow.update_date', 'subflow.seq', 'account.name', 'account.accountid', 'account.depart_t8', 'account.email')
                ->get();
            // Log::info($wws01_aTof_flows->count());
            $wws01_gToi_flows = Flow::wssGToIFlow()
                ->leftJoin(DB::raw('(SELECT * FROM subflow WHERE (form_key, seq) IN (SELECT form_key, MAX(seq) FROM subflow GROUP BY form_key)) as subflow'), 'flow.form_key', '=', 'subflow.form_key')
                ->leftJoin('account', 'subflow.current_assigner', '=', 'account.accountid')
                ->where('subflow.current_assigner', '<>', '00000')
                ->where('subflow.current_assigner', '<>', '')
                ->whereIn('account.accounttype', ['M', 'B', 'D', 'E', 'W'])
                ->select('flow.*', 'subflow.current_assigner', 'subflow.create_date', 'subflow.update_date', 'subflow.seq', 'account.name', 'account.accountid', 'account.depart_t8', 'account.email')
                ->get();
            // Log::info($wws01_gToi_flows->count());

            $bpm_flows = Workitem::from('lbpm_workitem as main')
                ->leftJoin('lbpm_process as process', 'process.fd_id', '=', 'main.fd_process_id')
                ->leftJoin('sys_org_element as users', 'users.fd_id', '=', 'main.fd_expected_id')
                ->where('process.doc_status', 20)
                ->where('users.fd_no', '<>', '')
                ->where('users.fd_no', '<>', null)
                ->select('main.fd_id as id', 'process.doc_subject', 'process.doc_status', 'process.fd_id', 'users.fd_no', 'users.fd_name', 'users.fd_id as user_id', 'main.fd_start_date as create_date', 'process.fd_last_handle_time as update_date')
                ->get();

            $groupedFlows = $flows->groupBy('current_assigner');
            $groupedWws01_aTof_flows = $wws01_aTof_flows->groupBy('current_assigner');
            $groupedWws01_gToi_flows = $wws01_gToi_flows->groupBy('current_assigner');
            $grouBpmFlows  = $bpm_flows->groupBy('fd_no');

            // log::info($grouBpmFlows['M0007']);
            //補上bpm送審給職位名稱的待簽，抓取該職位有哪些員工，並將該待簽塞進該員工的groupBpmFlows
            // $grouBpmFlows[null]->each(function($flow, $key) use (&$grouBpmFlows){
            //     $getPersons = $this->useDepartIdGetPersonId($flow->user_id);
            //     $getPersons->each(function($person) use (&$flow, &$grouBpmFlows) {
            //         $flow->fd_no = $person->fd_no;
            //         $flow->fd_name = $person->fd_name;
            //         if(!$grouBpmFlows->has($person->fd_no)){
            //             $grouBpmFlows->put($person->fd_no, collect());
            //         }
            //         $grouBpmFlows[$person->fd_no]->push($flow);
            //     });
            // });
            $groupedFlows->each(function ($flows, $key) use (&$notices) {
                $notices = $this->storeWmsNoticeNumber($flows, $notices);
            });
            $groupedWws01_aTof_flows->each(function ($flows, $key) use (&$notices) {
                $notices = $this->storeWmsNoticeNumber($flows, $notices);
            });
            $groupedWws01_gToi_flows->each(function ($flows, $key) use (&$notices) {
                $notices = $this->storeWmsNoticeNumber($flows, $notices);
            });
            $grouBpmFlows->each(function ($flows, $key) use (&$notices) {
                $notices = $this->storeBpmNoticeNumber($flows, $notices);
            });
            $prefix = '【期限管理系統】直屬員工待簽資料未完成通知';
            // log::info(json_encode($notices, JSON_UNESCAPED_UNICODE));
            foreach ($notices as $key => $notice) {
                $subject = $prefix . $key;
                // DeadlineManagementWmsJob::dispatch($subject, $key, $notice['info'], $notice['email']);
            }

            $this->logMessages[] = "直屬員工待簽資料未完成通知-完成通知發送";
            // 6.寄送成功通知信
            $subject = sprintf(
                '%s 同步多個表格資料-成功',
                Carbon::today()->format('Y-m-d')
            );

            // 成功通知
            Mail::send(
                'emails.job-log',
                [
                    'data'    => implode("\n", $this->logMessages), // 或錯誤訊息字串
                    'subject' => $subject, // 郵件主旨
                    'status'  => 'success', // 狀態
                ],
                function ($msg) use ($subject) {
                    $msg->to($this->recipientsSuccess)
                        ->subject($subject);
                }
            );
        } catch (\Exception $e) {
            $this->error('直屬員工待簽資料未完成通知-失敗：' . $e->getMessage());

            $subject = sprintf(
                '%s 直屬員工待簽資料未完成通知-失敗',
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

            return self::FAILURE;
        }
    }

    public function getManager($id)
    {
        if ($id == '' || $id == null || $id == 'admin') {
            return ['id' => '', 'name' => '-'];
        }
        if ($id === 'M0006') {
            return ['id' => '', 'name' => '-'];
        }
        try {
            $manager = Account::with('manager_info')->where('accountid', $id)->first();
            return ['id' => $manager->manager_t8, 'name' => $manager->manager_info ? $manager->manager_info->name : '-'];
        } catch (Exception $e) {
            log::info($id);
            return ['id' => '', 'name' => '-'];
        }
    }

    public function getLink($form_key)
    {
        return urlencode("sign/list.php?form_key=$form_key");
    }

    public function storeWmsNoticeNumber($flows, $notices)
    {
        $flows->each(function ($flow, $idx) use (&$notices) {
            $send_date = Carbon::parse($flow->create_date);
            $today = Carbon::today();
            // 工作日天數差異
            $diffInWeekdays = $today->diffInWeekdays($send_date, false);

            $differ_day = 0;  //從兩天開始算
            $user_id = $flow->current_assigner;
            $link = "";
            $isPassGM = false;
            while (true) {
                if ($isPassGM) break;
                if ($differ_day < 0) {
                    $user_id = $this->getManager($user_id)['id'];
                }
                if ($user_id == '') break;
                $differ_day = $differ_day - 2;
                if ($diffInWeekdays <= $differ_day) {
                    if (isset($notices[$user_id]['info'][$flow->current_assigner]['number'])) {
                        $notices[$user_id]['info'][$flow->current_assigner]['number'] += 1;
                    } else {
                        $user = Account::where('accountid', $user_id)->select('email')->first();
                        $email = $user->email;
                        $notices[$user_id]['info'][$flow->current_assigner]['number']  = 1;
                        $notices[$user_id]['info'][$flow->current_assigner]['name']  = $flow->name;
                        $notices[$user_id]['info'][$flow->current_assigner]['depart_no']  = $flow->depart_t8;
                        $notices[$user_id]['info'][$flow->current_assigner]['depart']  = $this->getDepartName($flow->depart_t8);
                        $notices[$user_id]['email'] = $email;
                        $manager = $this->getManager($flow->accountid);
                        $this->info(json_encode($manager));
                        $notices[$user_id]['info'][$flow->current_assigner]['manager_id'] = $manager['id'] ?? '-';
                        $notices[$user_id]['info'][$flow->current_assigner]['manager_name'] = $manager['name'] ?? '-';
                    }

                    if ($user_id === "M0006" || $user_id == "M0001") {
                        $isPassGM = true;
                    }
                } else {
                    break;
                }
            }
        });

        return $notices;
    }


    public function storeBpmNoticeNumber($flows, $notices)
    {
        $flows->each(function ($flow, $idx) use (&$notices) {
            $send_date = Carbon::parse($flow->update_date);
            $today = Carbon::today();
            // 工作日天數差異
            $diffInWeekdays = $today->diffInWeekdays($send_date, false);

            $differ_day = 0;  //從兩天開始算
            $user_id = $flow->fd_no;
            $link = "";
            $isPassGM = false;

            while (true) {
                if ($isPassGM) break;
                if ($differ_day < 0) {
                    $user_id = $this->getManager($user_id)['id'];
                }
                if ($user_id == '') break;
                $differ_day = $differ_day - 2;
                if ($diffInWeekdays <= $differ_day) {
                    if (isset($notices[$user_id]['info'][$flow->fd_no]['number'])) {
                        $notices[$user_id]['info'][$flow->fd_no]['number'] += 1;
                    } else {
                        $user = User::with('department:department_id,name')->where('accountid', $user_id)->select('email', 'depart_t8')->first();
                        if ($user !== null) {
                            $email = $user->email;
                            $notices[$user_id]['info'][$flow->fd_no]['number']  = 1;
                            $notices[$user_id]['info'][$flow->fd_no]['name']  = $flow->fd_name;
                            $notices[$user_id]['info'][$flow->fd_no]['depart_no']  = $user->depart_t8;
                            $notices[$user_id]['info'][$flow->fd_no]['depart']  = $user->department->name ?? '-';
                            $notices[$user_id]['email'] = $email;
                            $manager = $this->getManager($flow->fd_no);
                            $notices[$user_id]['info'][$flow->fd_no]['manager_id'] = $manager['id'];
                            $notices[$user_id]['info'][$flow->fd_no]['manager_name'] = $manager['name'];
                        }
                    }

                    if ($user_id === "M0006") {
                        $isPassGM = true;
                    }
                } else {
                    break;
                }
            }
        });

        return $notices;
    }

    public function getDepartName($id)
    {
        return DepartT8::where('department_id', $id)->select('name')->first()->name ?? '-'; //從wms撈部門名稱
        //return SysOrgElement::where('fd_no', $id)->select('fd_name')->first()->fd_name ?? '-'; //從bpm撈部門名稱
        // return T8ComDepartment::where('DeptId', $id)->select('DeptName')->first()->DeptName ?? '-';
    }

    public function useDepartIdGetPersonId($role_id)
    {
        $departments = SysOrgPostPerson::leftJoin('sys_org_element', 'sys_org_post_person.fd_personid', '=', 'sys_org_element.fd_id')
            ->where('fd_postid', $role_id)
            ->select('sys_org_element.fd_no', 'sys_org_element.fd_name')
            ->get();
        return $departments;
    }
}

/*
"M0174"=>[
    ['prm01', 'current_assigner', 'create_date', 'differ-date', 'link'],
]

*/
