<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockInOrderDetail extends Model
{
    protected $table = 'stock_in_order_details';
    protected $primaryKey = 'id';
    // public $timestamps = false;

    protected $fillable = [
        'stock_in_order_id',
        'purchase_order_item_id',
        'product_id',
        'location_id',
        'qty_expected',
        'qty_actual',
        'remark',
    ];

    //關聯：明細 → 合約 (多對一)
    public function stockInOrder()
    {
        return $this->belongsTo(StockInOrder::class, 'stock_in_order_id', 'id');
    }

    //關聯：明細 → 產品 (多對一)
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }

    //關聯：明細 → 庫位 (多對一)
    public function location()
    {
        return $this->belongsTo(Location::class, 'location_id', 'id');
    }

    public function purchaseOrderDetail()
    {
        return $this->belongsTo(purchaseOrdersDetail::class, 'purchase_order_item_id', 'id');
    }
}