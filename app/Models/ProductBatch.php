<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductBatch extends Model
{
    protected $fillable = [
        'product_id', 'warehouse_id', 'location_id',
        'batch_no', 'qty',
        'manufacture_date', 'expiry_date',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'qty'              => 'decimal:4',
        'manufacture_date' => 'date',
        'expiry_date'      => 'date',
    ];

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

    // 是否已過期
    public function getIsExpiredAttribute(): bool
    {
        return $this->expiry_date && $this->expiry_date->isPast();
    }

    // 是否即將過期（30天內）
    public function getIsExpiringSoonAttribute(): bool
    {
        return $this->expiry_date
            && !$this->is_expired
            && $this->expiry_date->diffInDays(now()) <= 30;
    }
}