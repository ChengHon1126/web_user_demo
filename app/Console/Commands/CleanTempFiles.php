<?php

namespace App\Console\Commands;

use App\Models\ScheduleJobLog; // 1.引用 log model
use Carbon\Carbon; // 日期處理
use Illuminate\Support\Facades\Mail; // 寄信
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;


class CleanTempFiles extends Command
{
    protected $signature = 'files:clean-temp {--hours=24 : 清理超過 N 小時的暫存檔}';
    protected $description = '清理過期的 FilePond 暫存檔案';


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

            $hours = (int) $this->option('hours');
            $cutoffTime = Carbon::now()->subHours($hours);

            $disk = Storage::disk('local');
            $tmpPath = 'tmp';

            if (!$disk->exists($tmpPath)) {
                $this->info('暫存目錄不存在,無需清理');
                return Command::SUCCESS;
            }

            $deletedCount = 0;
            $deletedSize = 0;

            // 遍歷所有使用者目錄
            $userDirs = $disk->directories($tmpPath);

            foreach ($userDirs as $userDir) {
                $files = $disk->files($userDir);

                foreach ($files as $file) {
                    $lastModified = $disk->lastModified($file);

                    // 檢查檔案是否超過指定時間
                    if ($lastModified < $cutoffTime->timestamp) {
                        $size = $disk->size($file);

                        if ($disk->delete($file)) {
                            $deletedCount++;
                            $deletedSize += $size;

                            Log::info('暫存檔案已清理', [
                                'file' => $file,
                                'size' => $size,
                                'last_modified' => Carbon::createFromTimestamp($lastModified)->toDateTimeString(),
                            ]);
                        }
                    }
                }

                // 如果使用者目錄已空,刪除目錄
                if (empty($disk->files($userDir)) && empty($disk->directories($userDir))) {
                    $disk->deleteDirectory($userDir);
                    $this->info("已刪除空目錄: {$userDir}");
                }
            }

            $this->info("清理完成:");
            $this->info("- 刪除檔案數: {$deletedCount}");
            $this->info("- 釋放空間: " . $this->formatBytes($deletedSize));



            $this->logMessages[] = "清理完成:";
            $this->logMessages[] = "- 刪除檔案數: {$deletedCount}";
            $this->logMessages[] = "- 釋放空間: " . $this->formatBytes($deletedSize);
            // 5.成功更新 log
            $logMessages = implode("\n", $this->logMessages);
            $log->update([
                'status'      => 'success',
                'finished_at' => now(),
            ]);

            // 6.寄送成功通知信
            $subject = sprintf(
                '%s 清理暫存檔案 - 成功',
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


            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("清理過程中發生錯誤: " . $e->getMessage());

            $subject = sprintf(
                '%s 清理暫存檔案 - 失敗',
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

            return Command::FAILURE;
        }
    }

    private function formatBytes($bytes)
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' bytes';
    }
}
