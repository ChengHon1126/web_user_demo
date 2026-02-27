<?php
/*
    簽核範本
    @author Zeke
    @date 2025-12-03
*/

namespace App\Http\Controllers\Approval;

use App\Http\Controllers\FlowController;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Actions\Common\File;
use App\Actions\Common\Table;
use App\Enums\Area;
use App\Http\Resources\FileResource;
use App\Models\User;
use App\Models\ProductSerial;
use App\Models\ProductStock;
use App\Models\purchaseOrders;
use App\Models\purchaseOrdersDetail;
use App\Models\StockInOrder;
use App\Models\StockInOrderDetail;
use App\Models\StockInSerial;
use App\Models\StockMovement;
use App\Models\T8Department;

class StockInOrderApprovalController extends FlowController implements HasMiddleware
{
    const FLOW_SLUG   = 'StockInOrder';
    const FLOW_HEIGHT = '260px';
    const FLOW_SCROLL = false;
    const FLOW_TITLE  = '入庫單流程';
    const FLOW_VIEW   = 'pages.approval.stock_in_order.index';
    const FLOW_JS     = 'approval/stock_in_order';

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
        $model = StockInOrder::with([
            'details',
            'details.purchaseOrderDetail',
            'details.product',
            'details.location.warehouse',
            'creator:id,account_id,name,area_no',
            'approvalRequest',
            'purchaseOrder.supplier',
            'attachments'
        ])->where('id', $id)->firstOrFail();
        // extract($this->get_form_data($model->contract_no));
        // ddd($model);
        return $this->showApprovalForm($model, [
            'mainData' => [
                'si_no'     => $model->si_no,
                'po_no'               => $model->purchaseOrder->po_no ?? '',
                // 'custom'                    => $model->custom,
                'area_no'                   => $model->area_no,
                'area_name'              => Area::txtShort($model->area_no),
                'created_by'                => $model->created_by,
                'created_at'                => $model->created_at,
                'dept_id'                   => $model->dept_id,
                'in_date'                    => $model->in_date,
                'remark'                    => $model->remark,
                'supplier_name'         => $model->purchaseOrder->supplier->name ?? '',
                'creator_dept_name'         => T8Department::find($model->dept_id)?->dept_name ?? '',
                'attachments'           => FileResource::collection($model->attachments),
            ],
            'detailItems'   => $model->details,
        ]);
    }

    //新增
    public function create(Request $request, $id)
    {
        extract($this->get_form_data($id));
        // ddd($purchaseOrder);
        return $this->createApprovalForm([
            //主資料
            'mainData' => [
                'po_id'               => $id,
                'po_no'               => $purchaseOrder->po_no,
                'area_no'            => $purchaseOrder->creator?->area_no,
                'area_name'            => Area::txtShort($purchaseOrder->creator?->area_no),
                'created_by'                => $purchaseOrder->created_by,
                'created_at'                => $purchaseOrder->created_at,
                'order_date'                   => $purchaseOrder->order_date,
                'expected_date'                => $purchaseOrder->expected_date,
                'creator_dept_name'         => User::find($purchaseOrder->created_by)?->department?->dept_name ?? '',
                'total_amount'          => $purchaseOrder->total_amount,
                'supplier_id'           => $purchaseOrder->supplier_id,
                'supplier_name'         => $purchaseOrder->supplier?->name ?? '',
                'in_date'                => date('Y-m-d'),
            ],
            //明細資料
            'detailItems'   => $purchaseOrder->details,
            'isCompleted' => false,  // 新建時永遠是 false
        ]);
    }

    //取得表單資料
    protected function get_form_data($id)
    {
        $datas = purchaseOrders::with([
            'details' => function ($q) {
                $q->with([
                    'product:id,name',
                    'location' => function ($q) {
                        $q->with(['warehouse:id,name'])->select('id', 'warehouse_id', 'name');
                    }
                ])->select(
                    DB::raw('id as purchase_order_item_id'),
                    'id',
                    'purchase_order_id',
                    'product_id',
                    'location_id',
                    'qty_ordered',
                    'qty_received',
                    'price',
                    'subtotal',
                    'remark',
                    // 計算剩餘數量
                    DB::raw('(qty_ordered - qty_received) as qty_remaining')
                );
            },
            'supplier:id,name',
            'creator',

        ])->where('id', $id)->first();
        // ddd($datas);
        return [
            'purchaseOrder'       => $datas,
        ];
    }

    //建立
    public function store(Request $request)
    {

        $table = new Table();
        $si_no = $table->getNewNo('SI', StockInOrder::class, 'si_no');
        // ddd($si_no);
        return $this->storeApprovalForm($request, [
            // 建立主表與明細
            'createModel' => function ($request) use ($si_no) {
                $model = StockInOrder::create([
                    'si_no' => $si_no,
                    'purchase_order_id' => $request->id,
                    'in_date' => $request->in_date,
                    'remark' => $request->remark ?? '',
                    'area_no' => $request->area_no,
                    'dept_id' => $request->dept_id,
                    'created_by' => Auth::id(),
                    'created_at' => now(),
                ]);

                // 寫入明細
                foreach ($request->detail as $item) {
                    StockInOrderDetail::create([
                        'stock_in_order_id'             => $model->id,
                        'purchase_order_item_id'        => $item['purchase_order_item_id'],
                        'product_id'                    => $item['product_id'],
                        'location_id'                   => $item['location_id'],
                        'qty_expected'                  => $item['qty_expected'],
                        'qty_actual'                    => $item['qty_actual'],
                        'remark'                        => $item['remark'] ?? '',
                    ]);
                }

                //寫入附件
                if ($request->filled('attachments')) {
                    File::syncFiles($model, $request->attachments, 'stock_in_order', 'attachments');
                }

                return $model;
            },
            // 自訂主旨
            'subject' => function ($model, $request) {
                return self::FLOW_TITLE . "：" . $model->si_no;
            },
        ]);
    }

    //更新
    public function update(Request $formData, $uuid)
    {
        return $this->updateApprovalForm($formData, $uuid, [
            // 更新主表與明細
            'updateModel' => function ($model, $formData) {
                // ddd($formData);
                $this->smartUpdate($model, $formData, [
                            'in_date',
                            'remark',
                        ]);
                        // 可以在流程開始時做些什麼
                if ($formData->has('detail')) {
                    StockInOrderDetail::where('stock_in_order_id', $model->id)->delete();
                    foreach ($formData->detail as $item) {
                        // ddd($item);
                        StockInOrderDetail::create([
                            'stock_in_order_id'             => $model->id,
                            'purchase_order_item_id'        => $item['purchase_order_item_id'],
                            'product_id'                    => $item['product_id'],
                            'location_id'                   => $item['location_id'],
                            'qty_expected'                  => $item['qty_expected'],
                            'qty_actual'                    => $item['qty_actual'],
                            'remark'                        => $item['remark'] ?? '',
                        ]);
                    }
                }
                if ($formData->filled('attachments')) {
                    File::syncFiles($model, $formData->attachments, 'stock_in_order', 'attachments');
                }
            },
            'onStep' => [
                // 節點名稱 
                'END' => function ($model, $formData, $request) {
                    $this->inStock($model->id);
                },
            ],
        ]);
    }

    private function inStock($id): void
    {
        $model = StockInOrder::with([
            'details',
            'details.location',
            'details.product',
        ])->findOrFail($id);
        // ddd($id);
        $hasAnyQty = $model->details->some(fn($d) => $d->qty_actual > 0);
        if (!$hasAnyQty) {
            throw new \Exception('至少需要一筆明細有入庫數量');
        }
        DB::transaction(function () use ($model) {
            foreach ($model->details as $detail) {
                // 跳過不需要入庫的明細（qty_actual = 0 表示這批不入）
                if ($detail->qty_actual <= 0) {
                    continue; // ← 改成 continue 跳過，不報錯
                }
                // 驗證：實際數量必須等於預計數量
                if ($detail->qty_actual != $detail->qty_expected) {
                    throw new \Exception(
                        "品項 {$detail->product->name} 實際入庫數量（{$detail->qty_actual}）" .
                            "必須等於預計入庫數量（{$detail->qty_expected}）"
                    );
                }
                // 驗證：不能超過採購剩餘數量
                $purchaseItem = purchaseOrdersDetail::find($detail->purchase_order_item_id);
                $remaining    = $purchaseItem->qty_ordered - $purchaseItem->qty_received;

                if ($detail->qty_actual > $remaining) {
                    throw new \Exception(
                        "品項 {$detail->product->name} 入庫數量（{$detail->qty_actual}）" .
                            "超過採購剩餘數量（{$remaining}）"
                    );
                }
                // 1. 建立序號並取得 serial_id 對應
                $serialMap = ProductSerial::createFromStockIn(
                    $detail->product_id,
                    $detail->location->warehouse_id,
                    $detail->location_id,
                    $detail->qty_actual,
                    Auth::id()
                );
                // 2. 建立入庫序號對應明細
                StockInSerial::createFromStockIn(
                    $detail->id,
                    array_values($serialMap) // serial_ids
                );
                $stockBefore = ProductStock::where([
                    'product_id'   => $detail->product_id,
                    'warehouse_id' => $detail->location->warehouse_id,
                    'location_id'  => $detail->location_id,
                ])->value('qty') ?? 0;
                // 3. 更新庫存快照
                ProductStock::stockIn(
                    $detail->product_id,
                    $detail->location->warehouse_id,
                    $detail->location_id,
                    $detail->qty_actual,
                    Auth::id()
                );
                // 4. 寫入異動流水帳
                StockMovement::recordStockIn(
                    productId: $detail->product_id,
                    warehouseId: $detail->location->warehouse_id,
                    locationId: $detail->location_id,
                    serialId: null, // 序號產品可以之後擴充
                    qtyBefore: $stockBefore, // 異動前庫存數量
                    qtyChange: $detail->qty_actual, // 異動數量（入庫為正）
                    refType: 'StockInOrder',
                    refId: $model->id,
                    createdBy: Auth::id(),
                    remark: $detail->remark ?? ''
                );

                $purchaseItem->increment('qty_received', $detail->qty_actual);

                // 4. 更新採購明細已入庫數量
                // purchaseOrdersDetail::where('id', $detail->purchase_order_item_id)
                //     ->increment('qty_received', $detail->qty_actual);
            }

            // 6. 更新採購單狀態（partial or received）
            $purchaseOrder = purchaseOrders::findOrFail($model->purchase_order_id);
            $purchaseOrder->updateStockInStatus(Auth::id());
        });
    }
}
