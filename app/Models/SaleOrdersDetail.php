<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleOrdersDetail extends Model
{
    protected $table = 'sale_orders_details';
    protected $primaryKey = 'id';
    // public $timestamps = false;

    protected $fillable = [
        'sale_order_id',
        'product_stock_id',
        'qty_ordered',
        'qty_shipped',
        'price',
        'subtotal',
        'remark',
    ];
    protected $casts = [
        'price' => 'integer',
        'subtotal' => 'integer',
    ];
    //關聯：明細 → 銷售訂單 (多對一)
    public function saleOrder()
    {
        return $this->belongsTo(SaleOrders::class, 'sale_order_id', 'id');
    }
    public function productStock()
    {
        return $this->belongsTo(ProductStock::class, 'product_stock_id', 'id');
    }
}
