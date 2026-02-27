<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductSupplier extends BaseModel
{
    protected $fillable = [
        'product_id',
        'supplier_id',
        'supplier_product_code',
        'purchase_price',
        'is_default',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
}
