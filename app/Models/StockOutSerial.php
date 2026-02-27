<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockOutSerial extends Model
{
    protected $table = 'stock_out_serials';

    protected $fillable = [
        'stock_out_order_detail_id',
        'serial_id',
    ];

    // ===== 關聯 =====

    public function stockOutOrderDetail()
    {
        return $this->belongsTo(StockOutOrderDetail::class, 'stock_out_order_detail_id');
    }

    public function serial()
    {
        return $this->belongsTo(ProductSerial::class, 'serial_id');
    }

    // ===== 批量建立 =====

    public static function createFromStockOut(
        int   $stockOutOrderItemId,
        array $serialIds
    ): void {
        $now     = now();
        $records = array_map(fn($serialId) => [
            'stock_out_order_detail_id' => $stockOutOrderItemId,
            'serial_id'               => $serialId,
            'created_at'              => $now,
            'updated_at'              => $now,
        ], $serialIds);

        self::insert($records);
    }
}