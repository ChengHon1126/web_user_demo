<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class purchaseOrdersDetail extends Model
{
    protected $table = 'purchase_orders_details';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'purchase_order_id',
        'product_id',
        'location_id',
        'qty_ordered',
        'price',
        'subtotal',
        'qty_received',
        'remark',
    ];
    protected $casts = [
        'price'  => 'integer',
        'subtotal'  => 'integer',
    ];
    //關聯：明細 → 合約 (多對一)
    public function purchaseOrders()
    {
        return $this->belongsTo(purchaseOrders::class, 'parent_id', 'id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }
    public function location()
    {
        return $this->belongsTo(Location::class, 'location_id', 'id');
    }
}
