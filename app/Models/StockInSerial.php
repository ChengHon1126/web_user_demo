<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockInSerial extends Model
{
    protected $fillable = [
        'stock_in_order_item_id',
        'serial_id',
    ];

    // ===== 關聯 =====

    public function stockInOrderItem()
    {
        return $this->belongsTo(StockInOrderDetail::class);
    }

    public function serial()
    {
        return $this->belongsTo(ProductSerial::class, 'serial_id');
    }

    // ===== 批量建立 =====

    /**
     * 入庫完成時，批量建立序號對應記錄
     * $serialMap = ['serial_no' => serial_id, ...]
     */
    public static function createFromStockIn(
        int   $stockInOrderDetailId,
        array $serialIds
    ): void {
        $now     = now();
        $records = array_map(fn($serialId) => [
            'stock_in_order_detail_id' => $stockInOrderDetailId,
            'serial_id'              => $serialId,
            'created_at'             => $now,
            'updated_at'             => $now,
        ], $serialIds);

        self::insert($records);
    }
}
/*** 
這張表的角色很單純，只是把**入庫明細**和**序號**串起來，方便之後查詢：

stock_in_order_items (1)
    └── stock_in_serials (多)
            └── product_serials (1)
*/