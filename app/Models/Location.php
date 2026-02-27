<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Location extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'warehouse_id', 'code', 'name',
        'capacity', 'is_active', 'remark',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'capacity'  => 'integer',
    ];

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function productStocks()
    {
        return $this->hasMany(ProductStock::class);
    }

    public function productSerials()
    {
        return $this->hasMany(ProductSerial::class);
    }

    public function productBatches()
    {
        return $this->hasMany(ProductBatch::class);
    }
}