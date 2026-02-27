<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductSerial extends Model
{
    protected $fillable = [
        'product_id', 'warehouse_id', 'location_id',
        'serial_no', 'status',
        'created_by', 'updated_by',
    ];

    const STATUS_IN_STOCK    = 'in_stock';
    const STATUS_SOLD        = 'sold';
    const STATUS_TRANSFERRED = 'transferred';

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

    // 狀態標籤
    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            self::STATUS_IN_STOCK    => '在庫',
            self::STATUS_SOLD        => '已售出',
            self::STATUS_TRANSFERRED => '調撥中',
            default                  => '未知',
        };
    }

    // Scope：在庫中
    public function scopeInStock($query)
    {
        return $query->where('status', self::STATUS_IN_STOCK);
    }

    // Scope：已售出
    public function scopeSold($query)
    {
        return $query->where('status', self::STATUS_SOLD);
    }

    /**
     * 產生序號
     * 格式：品牌代碼-年月-四位流水號
     * 例如：DAIKIN-202602-0001
     */
    public static function generateSerialNo(int $productId): string
    {
        // 取得品牌代碼
        $product   = Product::with('brand')->findOrFail($productId);
        $brandCode = $product->brand
            ? strtoupper($product->brand->name_en ?? $product->brand->name)
            : 'UNKNOWN';
        // 去除空白和特殊字元
        $brandCode = preg_replace('/[^A-Z0-9]/', '', $brandCode);
        $yearMonth = now()->format('Ym');
        $prefix    = "{$brandCode}-{$yearMonth}-";

        // 找出本月該品牌最大流水號（加鎖防止並發重複）
        $last = self::where('serial_no', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderByDesc('serial_no')
            ->value('serial_no');

        $seq = $last ? (int) substr($last, -4) + 1 : 1;

        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
        // ===== 入庫批量建立 =====

    /**
     * 入庫時批量自動產生序號
     */
    public static function createFromStockIn(
        int  $productId,
        int  $warehouseId,
        ?int $locationId,
        int  $qty,
        int  $createdBy
    ): array {
        $product = Product::with('brand')->findOrFail($productId);
        $brandCode = $product->brand
            ? strtoupper(preg_replace('/[^A-Z0-9]/i', '', $product->brand->name_en ?? $product->brand->name))
            : 'UNKNOWN';

        $yearMonth = now()->format('Ym');
        $prefix    = "{$brandCode}-{$yearMonth}-";

        // 加鎖查出目前最大流水號
        $last = self::where('serial_no', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderByDesc('serial_no')
            ->value('serial_no');

        $startSeq = $last ? (int) substr($last, -4) + 1 : 1;

        // 一次產生所有序號，流水號遞增
        $now     = now();
        $serials = [];

        for ($i = 0; $i < $qty; $i++) {
            $serials[] = [
                'product_id'   => $productId,
                'warehouse_id' => $warehouseId,
                'location_id'  => $locationId,
                'serial_no'    => $prefix . str_pad($startSeq + $i, 4, '0', STR_PAD_LEFT),
                'status'       => self::STATUS_IN_STOCK,
                'created_by'   => $createdBy,
                'updated_by'   => $createdBy,
                'created_at'   => $now,
                'updated_at'   => $now,
            ];
        }

        self::insert($serials);

        // 回傳 serial_no => id 對應
        return self::whereIn('serial_no', array_column($serials, 'serial_no'))
            ->pluck('id', 'serial_no')
            ->toArray();
    }

    // ===== 出庫 =====

    public static function markAsSold(array $serialIds, int $updatedBy): void
    {
        self::whereIn('id', $serialIds)->update([
            'status'     => self::STATUS_SOLD,
            'updated_by' => $updatedBy,
        ]);
    }

    // ===== 調撥 =====

    public static function transfer(
        array $serialIds,
        int   $warehouseId,
        ?int  $locationId,
        int   $updatedBy
    ): void {
        self::whereIn('id', $serialIds)->update([
            'warehouse_id' => $warehouseId,
            'location_id'  => $locationId,
            'status'       => self::STATUS_IN_STOCK,
            'updated_by'   => $updatedBy,
        ]);
    }
}