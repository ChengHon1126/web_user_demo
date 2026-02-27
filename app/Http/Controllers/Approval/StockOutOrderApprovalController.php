<?php
/*
    簽核範本
    @author Zeke
    @date 2025-12-03
*/

namespace App\Http\Controllers\Approval;

use App\Http\Controllers\FlowController;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use App\Actions\Common\File;
use App\Actions\Common\Table;
use App\Enums\Area;
use App\Http\Resources\FileResource;
use App\Models\User;
use App\Models\ApprovalRequest;
use App\Models\ProductSerial;
use App\Models\ProductStock;
use App\Models\SaleOrders;
use App\Models\SaleOrdersDetail;
use App\Models\StockMovement;
use App\Models\StockOutOrder;
use App\Models\StockOutOrderDetail;
use App\Models\StockOutSerial;
use App\Models\WMS\Wipwholestatus;


class StockOutOrderApprovalController extends FlowController implements HasMiddleware
{
    const FLOW_SLUG   = 'StockOutOrder';
    const FLOW_HEIGHT = '260px';
    const FLOW_SCROLL = false;
    const FLOW_TITLE  = '出庫單簽核';
    const FLOW_VIEW   = 'pages.approval.stock_out_order.index';
    const FLOW_JS     = 'approval/stock_out_order';

    //權限
    public static function middleware(): array
    {
        return [
            //new Middleware('permission:menu.6003.view',    only: ['index']),
            //new Middleware('permission:menu.6003.create',  only: ['create', 'store']),
            //new Middleware('permission:menu.6003.edit',    only: ['edit', 'update']),
            //new Middleware('permission:menu.6003.delete',  only: ['destroy']),
        ];
    }

    //顯示
    public function show($id)
    {
        $model = StockOutOrder::with([
            'details.productStock.product:id,name',
            'details.productStock.location:id,name,warehouse_id',
            'details.productStock.location.warehouse:id,name',
            'details.saleOrdersDetail:id,qty_ordered,qty_shipped,remark',
            'creator:id,account_id,name,area_no',
            'approvalRequest',
            'attachments',
        ])->where('id', $id)->firstOrFail();
        // ddd($model);
        return $this->showApprovalForm($model, [
            'mainData' => [
                'out_no'            => $model->out_no,
                'so_no'             => $model->saleOrder->so_no ?? '',
                'customer_name'         => $model->saleOrder->customer_name ?? '',
                'customer_address'        => $model->saleOrder->customer_address ?? '',
                'customer_phone'         => $model->saleOrder->customer_phone ?? '',
                'area_no'               => $model->area_no ?? '',
                'area_no_name'          => Area::txtShort($model->area_no ?? ''),
                'out_date'                => $model->out_date ?? '',
                'total_amount'              => $model->saleOrder->total_amount ?? 0,
                'created_at' => date('Y-m-d'),
            ],
            'detailItems'   => $model->details,
        ]);
    }

    //新增
    public function create($id)
    {
        extract($this->get_form_data($id));
        $area_no = auth()->user()->area_no;
        session(['area_no' => $area_no]);
        // ddd($datas);
        return $this->createApprovalForm([
            //主資料
            'mainData' => [
                'so_no'           => $datas->so_no,
                'sale_order_id'     => $id,
                'customer_name'                => $datas->customer_name ?? '',
                'customer_address'               => $datas->customer_address ?? '',
                'customer_phone'         => $datas->customer_phone ?? '',
                'area_no'               => $area_no ?? '',
                'area_no_name'          => Area::txtShort($area_no),
                'order_date'                => $datas->order_date,
                'total_amount'              => $datas->total_amount,
                'created_at' => date('Y-m-d'),
            ],
            //明細資料
            'detailItems'   => $datas->details,
        ]);
    }

    //取得表單資料
    protected function get_form_data($id)
    {
        $datas = SaleOrders::with([
            'details' => function ($q) {
                $q->with([
                    'productStock',
                    'productStock.product:id,name',
                    'productStock.product:id,name',
                    'productStock.location' => function ($q) {
                        $q->with(['warehouse:id,name'])->select('id', 'warehouse_id', 'name');
                    }
                ])
                    ->select(
                        'id',
                        'sale_order_id',
                        'product_stock_id',
                        'qty_ordered',
                        'qty_shipped',
                        'price',
                        'subtotal',
                        'remark',
                        // 計算剩餘數量
                        DB::raw('(qty_ordered - qty_shipped) as qty_remaining')
                    );
            },
            'creator:id,name',
        ])->where('id', $id)->first();
        return [
            'datas'       => $datas,
        ];
    }

    //建立
    public function store(Request $request)
    {

        $table = new Table();
        $out_no = $table->getNewNo('OUT', StockOutOrder::class, 'out_no');
        return $this->storeApprovalForm($request, [
            // 建立主表與明細
            'createModel' => function ($request) use ($out_no) {
                $model = StockOutOrder::create([
                    'out_no'                    => $out_no,
                    'sale_order_id'             => $request->sale_order_id,
                    'area_no'                   => $request->area_no,
                    'out_date'                  => $request->out_date,
                    'remark'                    => $request->remark,
                    'area_no'                   => $request->area_no ?? '',
                    'created_by'                => Auth::id(),
                    'updated_by'                => Auth::id(),
                ]);

                // 寫入明細
                foreach ($request->detail as $item) {
                    StockOutOrderDetail::create([
                        'stock_out_order_id'  => $model->id,
                        'sale_orders_detail_id' => $item['sale_orders_detail_id'],
                        'product_stock_id'        => $item['product_stock_id'],
                        'product_id'           => $item['product_id'],
                        'warehouse_id'          => $item['warehouse_id'],
                        'location_id'           => $item['location_id'],
                        'qty_expected'          => $item['qty_expected'],
                        'qty_actual'            => $item['qty_actual'],
                        'remark'                => $item['remark'],
                    ]);
                }
                //寫入附件
                if ($request->filled('attachments')) {
                    File::syncFiles($model, $request->attachments, 'stock_out_order', 'attachments');
                }

                return $model;
            },
            // 自訂主旨
            'subject' => function ($model, $request) {
                return self::FLOW_TITLE . "：" . $model->out_no;
            },
        ]);
    }

    //更新
    public function update(Request $formData, $uuid)
    {
        return $this->updateApprovalForm($formData, $uuid, [
            // 更新主表與明細
            'updateModel' => function ($model, $formData) {
                $this->smartUpdate($model, $formData, [
                    'out_date',
                    'remark',
                ]);
                if ($formData->has('detail')) {
                    StockOutOrderDetail::where('stock_out_order_id', $model->id)->delete();
                    foreach ($formData->detail as $item) {
                        // ddd($item);
                        StockOutOrderDetail::create([
                            'stock_out_order_id'             => $model->id,
                            'purchase_order_item_id'        => $item['purchase_order_item_id'],
                            'product_id'                    => $item['product_id'],
                            'location_id'                   => $item['location_id'],
                            'qty_expected'                  => $item['qty_expected'],
                            'qty_actual'                    => $item['qty_actual'],
                            'remark'                        => $item['remark'] ?? '',
                        ]);
                    }
                }
                //更新附件
                if ($formData->filled('attachments')) {
                    File::syncFiles($model, $formData->attachments, 'stock_out_order', 'attachments');
                }
            },
            'onStep' => [
                'START' => function ($model, $formData, $request) {
                },
                // 節點名稱 
                'END' => function ($model, $formData, $request) {
                    $this->outStock($model->id);
                },
            ],
        ]);
    }

    private function outStock($id): void
    {
        $model = StockOutOrder::with([
            'details',
            'details.product',
        ])->findOrFail($id);

        DB::transaction(function () use ($model) {
            foreach ($model->details as $detail) {

                // 驗證：實際數量必須等於預計數量
                if ($detail->qty_actual != $detail->qty_expected) {
                    throw new \Exception(
                        "品項 {$detail->product->name} 實際出庫數量（{$detail->qty_actual}）" .
                        "必須等於預計出庫數量（{$detail->qty_expected}）"
                    );
                }

                // FIFO 自動選序號
                $serials = ProductSerial::where('product_id', $detail->product_id)
                    ->where('warehouse_id', $detail->warehouse_id)
                    ->where('location_id', $detail->location_id)
                    ->where('status', ProductSerial::STATUS_IN_STOCK)
                    ->orderBy('created_at', 'asc')
                    ->lockForUpdate()
                    ->limit($detail->qty_actual)
                    ->get();

                // 驗證庫存夠不夠
                if ($serials->count() < $detail->qty_actual) {
                    throw new \Exception(
                        "品項 {$detail->product->name} 庫存序號不足，" .
                        "可用：{$serials->count()}，需要：{$detail->qty_actual}"
                    );
                }

                $serialIds = $serials->pluck('id')->toArray();

                // 1. 更新序號狀態 sold
                ProductSerial::markAsSold($serialIds, Auth::id());

                // 2. 建立出庫序號對應
                StockOutSerial::createFromStockOut($detail->id, $serialIds);

                // 3. 取得異動前庫存
                $stockBefore = ProductStock::where([
                    'product_id'   => $detail->product_id,
                    'warehouse_id' => $detail->warehouse_id,
                    'location_id'  => $detail->location_id,
                ])->value('qty') ?? 0;

                // 4. 扣減庫存
                ProductStock::stockOut(
                    $detail->product_id,
                    $detail->warehouse_id,
                    $detail->location_id,
                    $detail->qty_actual,
                    Auth::id()
                );

                // 5. 寫入異動流水帳
                StockMovement::recordStockOut(
                    productId:   $detail->product_id,
                    warehouseId: $detail->warehouse_id,
                    locationId:  $detail->location_id,
                    serialId:    null,
                    qtyBefore:   $stockBefore,
                    qtyChange:   $detail->qty_actual,
                    refType:     'StockOutOrder',
                    refId:       $model->id,
                    createdBy:   Auth::id(),
                    remark:      $detail->remark ?? ''
                );

                // 6. 更新銷售明細已出庫數量
                $saleDetail = SaleOrdersDetail::where('id', $detail->sale_orders_detail_id)->firstOrFail();
                // ddd($detail->qty_actual);
                $saleDetail->increment('qty_shipped', $detail->qty_actual);
            }
            // 8. 更新銷售單狀態
            $saleOrder = SaleOrders::findOrFail($model->sale_order_id);
            $saleOrder->updateShipStatus(Auth::id());
            // 7. 更新出庫單狀態
            $model->update([
                'status'       => StockOutOrder::STATUS_COMPLETED,
            ]);

            
        });
    }
}
