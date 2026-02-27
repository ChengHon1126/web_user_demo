<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\ProductStock;
use App\Models\StockInOrder;
use App\Models\StockMovement;
use App\Models\StockOutOrder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class InventoryController extends Controller implements HasMiddleware
{
    public const MENU_CODE = 'menu.12005.';

    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:' . self::MENU_CODE . 'view',    only: ['index']),
        ];
    }

    //列表
    public function index()
    {
        return view("partials.table", [
            'title' => '庫存查詢',
            'stitle' => '庫存查詢',
            'main' => 'procurement',
            'sub' => 'inventory',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            'ht2' => true, //兩行
            // 'toolbars' => 'pages/procurement/inventory/toolbar',
        ]);
    }

    public function data(Request $request)
    {
        $datas = ProductStock::with([
            'product',
            'product.brand:id,name',
            'product.productCategory:id,name',
            'product.unit:id,name',
            'location:id,code,name',
            'warehouse:id,code,name',
        ])
        // ->where('qty', '>', 0)
        ->get(); // 只顯示有庫存的項目
        // ddd($datas);
        $datas = $datas->map(function ($item) {
            return [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'warehouse_id' => $item->warehouse_id,
                'location_id' => $item->location_id,
                'product_code' => $item->product->code,
                'product_name' => $item->product->name,
                'brand_name' => $item->product->brand ? $item->product->brand->name : null,
                'warehouse_name' => $item->warehouse ? $item->warehouse->name : null,
                'location_name' => $item->location ? $item->location->name : null,
                'qty' => $item->qty,
                'unit_name' => $item->product->unit ? $item->product->unit->name : null,
                'category_name' => $item->product->productCategory ? $item->product->productCategory->name : null,
                'min_stock' => $item->product->min_stock,
                'status' => $item->qty > $item->product->min_stock ? 'normal' : 'low',
                'class' => $item->qty > $item->product->min_stock ? 'green' : 'orange',
                'message' => $item->qty > $item->product->min_stock ? '正常' : '低於安全庫存',
            ];
        });
        // ddd($datas);
        return response()->json($datas);
    }
    function detail($product_id, $warehouse_id, $location_id)
    {
        
        $datas =  StockMovement::with([
            'product:id,code,name',
            'product.brand:id,name',
            'location:id,code,name',
            'warehouse:id,code,name',
        ])->where('product_id', $product_id)
        ->where('warehouse_id', $warehouse_id)
        ->where('location_id', $location_id)
        ->first();
        // ddd($datas);
        return view('pages.procurement.inventory.detail', [
            'title' => '庫存明細',
            'detail' => 'inventoryDetail',
            'datas' => $datas,
        ]);
    }
    public function detailData($product_id, $warehouse_id, $location_id)
    {
        $datas =  StockMovement::with([
            'product:id,code,name',
            'product.brand:id,name',
            'location:id,code,name',
            'warehouse:id,code,name',
        ])->where('product_id', $product_id)
        ->where('warehouse_id', $warehouse_id)
        ->where('location_id', $location_id)
        ->get()
        ->pipe(function ($movements) {
            // 分類收集所有 ref_id
            $stockInIds  = $movements->where('ref_type', 'StockInOrder')->pluck('ref_id')->unique();
            $stockOutIds = $movements->where('ref_type', 'StockOutOrder')->pluck('ref_id')->unique();

            // 一次查完，包含 approvalRequest
            $stockInMap = StockInOrder::with('approvalRequest')
                ->whereIn('id', $stockInIds)
                ->get()
                ->keyBy('id')
                ->map(fn($o) => [
                    'ref_no'  => $o->si_no,
                    'uuid'    => $o->approvalRequest?->uuid,
                ]);

            $stockOutMap = StockOutOrder::with('approvalRequest')
                ->whereIn('id', $stockOutIds)
                ->get()
                ->keyBy('id')
                ->map(fn($o) => [
                    'ref_no'  => $o->out_no,
                    'uuid'    => $o->approvalRequest?->uuid,
                ]);

            return $movements->map(function ($item) use ($stockInMap, $stockOutMap) {
                $ref = match($item->ref_type) {
                    'StockInOrder'  => $stockInMap[$item->ref_id]  ?? null,
                    'StockOutOrder' => $stockOutMap[$item->ref_id] ?? null,
                    default         => null,
                };

                return [
                    'id'         => $item->id,
                    'type'       => $item->type_label,
                    'qty_before' => $item->qty_before,
                    'qty_change' => $item->qty_change,
                    'qty_after'  => $item->qty_after,
                    'created_at' => $item->created_at->format('Y-m-d H:i'),
                    'ref_no'     => $ref['ref_no'] ?? '-',
                    'uuid'       => $ref['uuid']   ?? null,
                ];
            });
        });

        return response()->json($datas);
    }
}
