<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\WMS\QuotationHeader;

/**
 * 維保報價單料件追蹤
 */
class QuotationMaterialTracking extends Model
{
    protected $connection = 'wms';
    
    protected $table = 'quotation_material_tracking';
    
    protected $fillable = [
        'quotation_id',
        'started_at',
        'status',
        'notified_at',
        'notes',
    ];
    
    protected $casts = [
        'started_at' => 'datetime',
        'notified_at' => 'datetime',
    ];
    
    /**
     * 與報價單的關聯
     */
    public function quotation()
    {
        return $this->belongsTo(QuotationHeader::class, 'quotation_id');
    }
    
    /**
     * 範圍查詢：追蹤中的記錄
     */
    public function scopeTracking($query)
    {
        return $query->where('status', 'tracking');
    }
    
    /**
     * 範圍查詢：已通知的記錄
     */
    public function scopeNotified($query)
    {
        return $query->where('status', 'notified');
    }
    
    /**
     * 檢查是否超過期限
     * 
     * @param int $minutes 期限分鐘數（正式環境：43200=30天，測試環境：5分鐘）
     * @return bool
     */
    public function isOverdue($minutes = null)
    {
        if ($minutes === null) {
            // 根據環境自動判斷：測試環境 5 分鐘，正式環境 30 天
            $minutes = app()->environment('local') ? 5 : 43200; // 30天 = 43200分鐘
        }
        
        return $this->started_at->addMinutes($minutes)->isPast();
    }
}
