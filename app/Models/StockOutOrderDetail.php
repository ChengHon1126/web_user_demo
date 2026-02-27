<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockOutOrderDetail extends Model
{
    protected $table = 'stock_out_order_details';
    protected $primaryKey = 'id';
    // public $timestamps = false;

    protected $fillable = [
        'stock_out_order_id',
        'sale_orders_detail_id',
        'product_stock_id',
        'product_id',
        'warehouse_id',
        'location_id',
        'qty_expected',
        'qty_actual',
        'remark',
    ];

    //關聯：明細 → 出庫單 (多對一)
    public function stockOutOrder()
    {
        return $this->belongsTo(StockOutOrder::class, 'sale_orders_detail_id', 'id');
    }

    public function saleOrdersDetail()
    {
        return $this->belongsTo(SaleOrdersDetail::class, 'sale_orders_detail_id', 'id');
    }

    public function productStock()
    {
        return $this->belongsTo(ProductStock::class, 'product_stock_id', 'id');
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