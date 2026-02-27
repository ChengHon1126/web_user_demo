<?php

namespace App\Jobs;

use App\Actions\Common\OldWms;
use App\Enums\Area;
use App\Models\WMS\QuotationHeader;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

/**
 * 維保報價單-料已領出但未完工通知
 */
class SendQuotationMaterialUsedNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $quotation;
    protected $recipient;

    /**
     * Create a new job instance.
     */
    public function __construct(QuotationHeader $quotation, string $recipient = 'sfad159357@masada.com.tw')
    {
        $this->quotation = $quotation;
        $this->recipient = $recipient;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $quotation = $this->quotation;
            
            // 重新載入最新資料
            $quotation->refresh();
            $quotation->load('details');
            
            $subject = "【期限管理】維保報價單{$quotation->id}-{$quotation->company_name}，未完工超過期限通知";
            
            // 取得追蹤記錄
            $tracking = \App\Models\QuotationMaterialTracking::where('quotation_id', $quotation->id)
                ->latest()
                ->first();
            
            $daysElapsed = $tracking ? $tracking->started_at->diffInDays(now()) : 0;
            $environment = app()->environment('local') ? '測試環境(5分鐘)' : '正式環境(30天)';
            
            // 組織郵件內容
            $content = $this->buildEmailContent($quotation, $tracking, $daysElapsed, $environment);
            
            Mail::html($content, function ($message) use ($subject) {
                $message->to($this->recipient)
                    ->subject($subject);
            });

            Log::info("維保報價單通知郵件已發送", [
                'quotation_id' => $this->quotation->id,
                'recipient' => $this->recipient,
                'days_elapsed' => $daysElapsed,
            ]);
        } catch (\Exception $e) {
            Log::error("維保報價單通知郵件發送失敗", [
                'quotation_id' => $this->quotation->id ?? 'unknown',
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }
    
    /**
     * 建立郵件內容
     */
    protected function buildEmailContent($quotation, $tracking, $daysElapsed, $environment)
    {
        $startDate = $tracking ? $tracking->started_at->format('Y-m-d H:i:s') : '未知';
        $quotationLink = config('app.url') . "/quotation/{$quotation->id}"; // 根據實際路由調整
        
        // 手動查詢維保人員資訊（跨資料庫查詢）
        $repairStaff = \App\Models\User::on('wms')
            ->where('account_id', $quotation->repair_staff)
            ->first();
        $repairStaffDisplay = $repairStaff 
            ? "{$repairStaff->name}({$repairStaff->account_id})" 
            : $quotation->repair_staff;
        
        // 獲取維保主管資訊
        $repairLeader = $repairStaff && $repairStaff->leader ? $repairStaff->leader : null;
        $repairLeaderDisplay = $repairLeader 
            ? "{$repairLeader->name}({$repairLeader->account_id})" 
            : '未設定';
        
        // 區域代號轉中文
        $areaDisplay = Area::txt($quotation->area);

            $quotationLink = OldWms::get_link_iframe('maintenance_quotation/quotation_detail.php', $repairLeader->account_id, $repairLeader->name) . '&id=' . $quotation->id;
        
        return 
                "<div style='font-family: Arial, sans-serif; line-height: 1.6; max-width: 800px;'>" .
                "<table style='width: 100%; border-collapse: collapse; margin: 20px 0;'>" .
                "<tr><td style='padding: 8px; background-color: #f5f5f5; font-weight: bold; width: 30%; border: 1px solid #ddd;'>報價單號</td><td style='padding: 8px; border: 1px solid #ddd;'>{$quotation->id}</td></tr>" .
                "<tr><td style='padding: 8px; background-color: #f5f5f5; font-weight: bold; border: 1px solid #ddd;'>區域</td><td style='padding: 8px; border: 1px solid #ddd;'>{$areaDisplay}</td></tr>" .
                "<tr><td style='padding: 8px; background-color: #f5f5f5; font-weight: bold; border: 1px solid #ddd;'>維保人員</td><td style='padding: 8px; border: 1px solid #ddd;'>{$repairStaffDisplay}</td></tr>" .
                "<tr><td style='padding: 8px; background-color: #f5f5f5; font-weight: bold; border: 1px solid #ddd;'>維保主管</td><td style='padding: 8px; border: 1px solid #ddd;'>{$repairLeaderDisplay}</td></tr>" .
                "<tr><td style='padding: 8px; background-color: #f5f5f5; font-weight: bold; border: 1px solid #ddd;'>客戶名稱</td><td style='padding: 8px; border: 1px solid #ddd;'>{$quotation->company_name}</td></tr>" .
                "<tr><td style='padding: 8px; background-color: #f5f5f5; font-weight: bold; border: 1px solid #ddd;'>作番號</td><td style='padding: 8px; border: 1px solid #ddd;'>{$quotation->elevator_id}</td></tr>" .
                "<tr><td style='padding: 8px; background-color: #f5f5f5; font-weight: bold; border: 1px solid #ddd;'>工程內容</td><td style='padding: 8px; border: 1px solid #ddd;'>{$quotation->project_name}</td></tr>" .
                "<tr><td style='padding: 8px; background-color: #f5f5f5; font-weight: bold; border: 1px solid #ddd;'>工程地址</td><td style='padding: 8px; border: 1px solid #ddd;'>{$quotation->project_address}</td></tr>" .
                "<tr><td style='padding: 8px; background-color: #f5f5f5; font-weight: bold; border: 1px solid #ddd;'>報價單連結</td><td style='padding: 8px; border: 1px solid #ddd;'><a href='{$quotationLink}' style='color: #0066cc; text-decoration: none; font-weight: bold; background-color: #e7f3ff; padding: 5px 10px; border-radius: 4px; display: inline-block;'>📋 點我進入報價單</a></td></tr>" .
                "</table>" .
                "<h3 style='color: #5cb85c; border-bottom: 1px solid #5cb85c; padding-bottom: 5px;'>【狀態說明】</h3>" .
                "<p><strong>開始追蹤時間:</strong> {$startDate} <span style='color: #999;'>(最後一個料件領出作為開始追蹤點)</span></p>" .
                "<p><strong>已經過天數:</strong> <span style='color: #d9534f; font-size: 18px; font-weight: bold;'>{$daysElapsed} 天</span></p>" .
                "<p style='color: #d9534f; padding: 10px; background-color: #fff3cd; border-left: 4px solid #d9534f;'>但報價單狀態仍為「已審核」，尚未開立發票進入T8系統。</p>" .
                "<hr style='margin: 20px 0; border: none; border-top: 1px solid #ddd;'>" .
                "<p style='color: #999; font-size: 12px;'>此為系統自動通知郵件，請勿直接回覆。</p>" .
                "</div>";
    }
    
    /**
     * 建立料件明細表格
     */
    protected function buildDetailsTable($details)
    {
        $table = "品項代碼\t數量\t倉管狀態\t備註\n";
        $table .= str_repeat("-", 60) . "\n";
        
        foreach ($details as $detail) {
            $table .= sprintf(
                "%s\t%d\t%s\t%s\n",
                $detail->item_code,
                $detail->quantity,
                $detail->w_status,
                $detail->notes ?? '-'
            );
        }
        
        return $table;
    }
}
