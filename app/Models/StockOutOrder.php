<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class StockOutOrder extends Model
{
    use SoftDeletes;

    protected $table = 'stock_out_order';
    protected $primaryKey = 'id';
    // public $timestamps = false;
    const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'out_no',
        'sale_order_id',
        'out_date',
        'area_no',
        'remark',
        'status',
        'dept_id',
        'created_by',
        'updated_by',
        'approval_status',
        'approval_requests_id',
    ];

  
    public function getMorphClass()
    {
        return static::class;
    }

    //關聯：合約 → 明細 (一對多)
    public function details()
    {
        return $this->hasMany(StockOutOrderDetail::class, 'stock_out_order_id', 'id');
    }

    public function saleOrder()
    {
        return $this->belongsTo(SaleOrders::class, 'sale_order_id', 'id');
    }

    //關聯：日誌 → 使用者 (建立者)
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    //關聯：日誌 → 簽核流程
    public function approvalRequest()
    {
        return $this->belongsTo(ApprovalRequest::class, 'approval_requests_id', 'id');
    }

    public function approvalStatus()
    {
        return $this->belongsTo(ApprovalStatus::class, 'approval_status', 'status');
    }
    //關聯：合約 → 附件 (多型一對多)
    public function attachments()
    {
        return $this->morphMany(Files::class, 'fileable');
    }
}
