<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class purchaseOrders extends Model
{
    use SoftDeletes;

    protected $table = 'purchase_orders';

    // status 常數
    const STATUS_DRAFT     = 'draft';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_PARTIAL   = 'partial';   // 部分入庫
    const STATUS_RECEIVED  = 'received';  // 全部入庫完成
    const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'po_no',
        'supplier_id',
        'warehouse_id',
        'total_amount',
        'status',
        'order_date',
        'expected_date',
        'received_date',
        'remark',
        'dept_id',
        'created_by',
        'updated_by',
        'confirmed_by',
        'confirmed_at',
        'approval_status',
        'approval_requests_id',
        'updated_by',
        'updated_at',
    ];

    protected $casts = [
        'total_amount'  => 'integer',
    ];

    // ===== 關聯 =====

    public function details()
    {
        return $this->hasMany(purchaseOrdersDetail::class, 'purchase_order_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmedBy()
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function approvalRequest()
    {
        return $this->belongsTo(ApprovalRequest::class, 'approval_requests_id');
    }

    public function approvalStatus()
    {
        return $this->belongsTo(ApprovalStatus::class, 'approval_status');
    }

    public function attachments()
    {
        return $this->morphMany(Files::class, 'fileable');
    }

    public function stockInOrders()
    {
        return $this->hasMany(StockInOrder::class, 'purchase_order_id');
    }

    // ===== 狀態標籤 =====

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT     => '草稿',
            self::STATUS_CONFIRMED => '已確認',
            self::STATUS_PARTIAL   => '部分入庫',
            self::STATUS_RECEIVED  => '已入庫',
            self::STATUS_CANCELLED => '已取消',
            default                => '未知',
        };
    }

    // ===== 入庫完成後更新採購單狀態 =====

    public function updateStockInStatus(int $updatedBy): void
    {
        // 計算總採購量 vs 總已入庫量
        $totalOrdered  = $this->details()->sum('qty_ordered');
        $totalReceived = $this->details()->sum('qty_received');

        if ($totalReceived <= 0) {
            return;
        }

        $newStatus = $totalReceived >= $totalOrdered
            ? self::STATUS_RECEIVED
            : self::STATUS_PARTIAL;

        $this->update([
            'status'      => $newStatus,
            'updated_by'  => $updatedBy,
        ]);
    }
}
