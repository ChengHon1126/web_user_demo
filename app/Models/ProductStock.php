<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductStock extends Model
{
    protected $fillable = [
        'product_id',
        'warehouse_id',
        'location_id',
        'qty',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'qty' => 'integer',
    ];

    // ===== 關聯 =====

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

    // ===== 核心方法 =====

    /**
     * 入庫：增加庫存
     */
    public static function stockIn(
        int  $productId,
        int  $warehouseId,
        ?int $locationId,
        float $qty,
        int  $updatedBy
    ): self {
        $stock = self::firstOrCreate(
            [
                'product_id'   => $productId,
                'warehouse_id' => $warehouseId,
                'location_id'  => $locationId,
            ],
            [
                'qty'        => 0,
                'created_by' => $updatedBy,
                'updated_by' => $updatedBy,
            ]
        );

        $stock->increment('qty', $qty);
        $stock->update(['updated_by' => $updatedBy]);

        return $stock->fresh();
    }

    /**
     * 出庫：扣減庫存
     */
    public static function stockOut(
        int   $productId,
        int   $warehouseId,
        ?int  $locationId,
        float $qty,
        int   $updatedBy
    ): self {
        $stock = self::where([
            'product_id'   => $productId,
            'warehouse_id' => $warehouseId,
            'location_id'  => $locationId,
        ])->lockForUpdate()->firstOrFail();

        if ($stock->qty < $qty) {
            throw new \Exception(
                "庫存不足，目前庫存：{$stock->qty}，要出庫：{$qty}"
            );
        }

        $stock->decrement('qty', $qty);
        $stock->update(['updated_by' => $updatedBy]);

        return $stock->fresh();
    }

    /**
     * 調撥：從來源扣減，目的地增加
     * 使用時機:調撥完成時
     */
    public static function transfer(
        int   $productId,
        int   $fromWarehouseId,
        ?int  $fromLocationId,
        int   $toWarehouseId,
        ?int  $toLocationId,
        float $qty,
        int   $updatedBy
    ): void {
        self::stockOut($productId, $fromWarehouseId, $fromLocationId, $qty, $updatedBy);
        self::stockIn($productId, $toWarehouseId, $toLocationId, $qty, $updatedBy);
    }

    /**
     * 盤點調整：直接設定數量
     * 使用時機:盤點完成時，人工調整庫存數量
     */
    public static function adjust(
        int   $productId,
        int   $warehouseId,
        ?int  $locationId,
        float $newQty,
        int   $updatedBy
    ): self {
        $stock = self::firstOrCreate(
            [
                'product_id'   => $productId,
                'warehouse_id' => $warehouseId,
                'location_id'  => $locationId,
            ],
            [
                'qty'        => 0,
                'created_by' => $updatedBy,
                'updated_by' => $updatedBy,
            ]
        );

        $stock->update([
            'qty'        => $newQty,
            'updated_by' => $updatedBy,
        ]);

        return $stock->fresh();
    }

    // ===== 查詢 =====

    /**
     * 取得產品總庫存（跨倉庫）
     */
    public static function getTotalQty(int $productId): float
    {
        return self::where('product_id', $productId)->sum('qty');
    }

    /**
     * 取得產品在某倉庫的庫存
     */
    public static function getWarehouseQty(int $productId, int $warehouseId): float
    {
        return self::where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->sum('qty');
    }

    /**
     * 低庫存清單
     */
    public static function getLowStock(): \Illuminate\Database\Eloquent\Collection
    {
        return self::with(['product', 'warehouse', 'location'])
            ->join('products', 'product_stocks.product_id', '=', 'products.id')
            ->whereRaw('product_stocks.qty <= products.min_stock')
            ->where('products.min_stock', '>', 0)
            ->select('product_stocks.*')
            ->get();
    }
}
