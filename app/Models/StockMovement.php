<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = [
        'product_id',
        'warehouse_id',
        'location_id',
        'serial_id',
        'type',
        'ref_type',
        'ref_id',
        'qty_before',
        'qty_change',
        'qty_after',
        'created_by',
        'remark',
    ];

    protected $casts = [
        'qty_before' => 'integer',
        'qty_change' => 'integer',
        'qty_after'  => 'integer',
    ];

    // 類型標籤
    const TYPE_STOCK_IN     = 'stock_in';
    const TYPE_STOCK_OUT    = 'stock_out';
    const TYPE_TRANSFER_IN  = 'transfer_in';
    const TYPE_TRANSFER_OUT = 'transfer_out';
    const TYPE_COUNT_ADJUST = 'count_adjust';

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            self::TYPE_STOCK_IN     => '採購入庫',
            self::TYPE_STOCK_OUT    => '銷售出庫',
            self::TYPE_TRANSFER_IN  => '調撥入',
            self::TYPE_TRANSFER_OUT => '調撥出',
            self::TYPE_COUNT_ADJUST => '盤點調整',
            default                 => '未知',
        };
    }

    // 關聯
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function serial()
    {
        return $this->belongsTo(ProductSerial::class, 'serial_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // 多型態來源單據
    public function reference()
    {
        return $this->morphTo('ref');
    }

    // ===== 靜態方法 =====

    /**
     * 記錄入庫異動
     */
    public static function recordStockIn(
        int    $productId,
        int    $warehouseId,
        ?int   $locationId,
        ?int   $serialId,
        float  $qtyBefore,
        float  $qtyChange,
        string $refType,
        int    $refId,
        int    $createdBy,
        string $remark = ''
    ): self {
        return self::create([
            'product_id'   => $productId,
            'warehouse_id' => $warehouseId,
            'location_id'  => $locationId,
            'serial_id'    => $serialId,
            'type'         => self::TYPE_STOCK_IN,
            'ref_type'     => $refType,
            'ref_id'       => $refId,
            'qty_before'   => $qtyBefore,
            'qty_change'   => $qtyChange,
            'qty_after'    => $qtyBefore + $qtyChange,
            'created_by'   => $createdBy,
            'remark'       => $remark,
        ]);
    }

    /**
     * 記錄出庫異動
     */
    public static function recordStockOut(
        int    $productId,
        int    $warehouseId,
        ?int   $locationId,
        ?int   $serialId,
        float  $qtyBefore,
        float  $qtyChange,
        string $refType,
        int    $refId,
        int    $createdBy,
        string $remark = ''
    ): self {
        return self::create([
            'product_id'   => $productId,
            'warehouse_id' => $warehouseId,
            'location_id'  => $locationId,
            'serial_id'    => $serialId,
            'type'         => self::TYPE_STOCK_OUT,
            'ref_type'     => $refType,
            'ref_id'       => $refId,
            'qty_before'   => $qtyBefore,
            'qty_change'   => -abs($qtyChange), // 確保是負數
            'qty_after'    => $qtyBefore - $qtyChange,
            'created_by'   => $createdBy,
            'remark'       => $remark,
        ]);
    }
}
