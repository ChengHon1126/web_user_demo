<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SaleOrders extends Model
{
    use SoftDeletes;

    protected $table = 'sale_orders';
    protected $primaryKey = 'id';
    // public $timestamps = false;

    protected $fillable = [
        'so_no',
        'customer_name',
        'customer_phone',
        'customer_address',
        'order_date',
        'total_amount',
        'area_no',
        'created_by',
        'updated_by',
        'approval_status',
        'approval_requests_id',
        'status',          // ← 補上
        'dept_id',         // ← 補上

    ];

    protected $casts = [
        'total_amount' => 'integer',
    ];

    const STATUS_DRAFT     = 'draft';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_PARTIAL   = 'partial';
    const STATUS_SHIPPED   = 'shipped';
    const STATUS_CANCELLED = 'cancelled';

    public function getMorphClass()
    {
        return static::class;
    }

    //關聯：合約 → 明細 (一對多)
    public function details()
    {
        return $this->hasMany(SaleOrdersDetail::class, 'sale_order_id', 'id');
    }

    //關聯：日誌 → 使用者 (建立者)
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function stockOutOrders()
    {
        return $this->hasMany(StockOutOrder::class, 'sale_order_id');
    }
        
    //關聯：日誌 → 簽核流程
    public function approvalRequest()
    {
        return $this->belongsTo(ApprovalRequest::class, 'approval_requests_id', 'id');
    }

    public function approvalStatus()
    {
        return $this->belongsTo(ApprovalStatus::class, 'approval_status', 'id');
    }

    //關聯：合約 → 附件 (多型一對多)
    public function attachments()
    {
        return $this->morphMany(Files::class, 'fileable');
    }

    public function updateShipStatus(int $updatedBy): void
    {
        $totalOrdered  = $this->details()->sum('qty_ordered');
        $totalShipped  = $this->details()->sum('qty_shipped');

        if ($totalShipped <= 0) return;

        $newStatus = $totalShipped >= $totalOrdered
            ? self::STATUS_SHIPPED
            : self::STATUS_PARTIAL;

        $this->update([
            'status'       => $newStatus,
            'updated_by'   => $updatedBy,
        ]);
    }
}
