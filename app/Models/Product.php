<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code', 'name', 'brand_id', 'spec',
        'barcode', 'refrigerant', 'voltage',
        'category_id', 'unit_id', 'supplier_id',
        'cost', 'price',
        'min_stock', 'max_stock',
        'is_batch', 'is_serial',
        'is_active', 'remark',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'cost'      => 'integer',
        'price'     => 'integer',
        'min_stock' => 'integer',
        'max_stock' => 'integer',
        'is_batch'  => 'boolean',
        'is_serial' => 'boolean',
        'is_active' => 'boolean',
    ];

    // 關聯
    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function category()
    {
        return $this->belongsTo(ProductCategory::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function stocks()
    {
        return $this->hasMany(ProductStock::class);
    }
    public function productCategory()
    {
        return $this->belongsTo(ProductCategory::class, 'category_id', 'id');
    }

    public function serials()
    {
        return $this->hasMany(ProductSerial::class);
    }

    public function batches()
    {
        return $this->hasMany(ProductBatch::class);
    }

    // 取得總庫存
    public function getTotalStockAttribute(): float
    {
        return $this->stocks()->sum('qty');
    }

    // 是否低庫存
    public function getIsLowStockAttribute(): bool
    {
        return $this->min_stock > 0 && $this->total_stock <= $this->min_stock;
    }
}