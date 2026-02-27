<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Warehouse extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'address',
        'is_active',
        'created_by',
        'updated_by'
    ];

    public function stocks()
    {
        return $this->hasMany(ProductStock::class);
    }

    public function batches()
    {
        return $this->hasMany(ProductBatch::class);
    }
    public function locations()
    {
        return $this->hasMany(Location::class);
    }

    public function productStocks()
    {
        return $this->hasMany(ProductStock::class);
    }

    public function productSerials()
    {
        return $this->hasMany(ProductSerial::class);
    }
}
