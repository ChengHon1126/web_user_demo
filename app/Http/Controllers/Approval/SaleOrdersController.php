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
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\SaleOrders;
use App\Models\SaleOrdersDetail;
use App\Models\WMS\Wipwholestatus;


class SaleOrdersController extends FlowController implements HasMiddleware
{
    const FLOW_SLUG   = 'SaleOrders';
    const FLOW_HEIGHT = '260px';
    const FLOW_SCROLL = false;
    const FLOW_TITLE  = '銷售訂單';
    const FLOW_VIEW   = 'pages.approval.sale_orders.index';
    const FLOW_JS     = 'approval/sale_orders';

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
        $model = SaleOrders::with([
            'details',
            'details.productStock',
            'details.productStock.product:id,code,name',
            'details.productStock.location:id,name,code',
            'details.productStock.warehouse:id,name',
            'attachments'
        ])->where('id', $id)->firstOrFail();
        // extract($this->get_form_data());
        // ddd($model);
        // ddd($model->details);
        return $this->showApprovalForm($model, [
            'mainData' => [
                'so_no'                     => $model->so_no,
                'customer_name'             => $model->customer_name,
                'customer_phone'            => $model->customer_phone,
                'customer_address'          => $model->customer_address,
                'order_date'                => $model->order_date,
                'total_amount'              => $model->total_amount,
                'created_by'                => $model->created_by,
                'created_at'                => $model->created_at,
                // 'dept_id'                   => $model->dept->dept_id,
                // 'creator_dept_name'         => $model->dept->dept_name ?? '',
                'attachments'           => FileResource::collection($model->attachments),
            ],
            'detailItems'   => $model->details,
        ]);
    }

    //新增
    public function create(Request $request)
    {
        extract($this->get_form_data());
        return $this->createApprovalForm([
            //主資料
            'mainData' => [
                // 'contract_no'           => $contract_no,
                // 'custom'                => $wips->first()?->custom ?? '',
                // 'address'               => $wips->first()?->address ?? '',
                // 'area_no'               => $area_no,
                // 'area_no_name'          => Area::txtShort($area_no),
            ],
            'options' => [
                'products' => $products,
                'product_stocks' => $product_stocks,
                // 'location' => $location,
            ],
            //明細資料
            // 'detailItems'   => $wips,
        ]);
    }

    //取得表單資料
    protected function get_form_data()
    {
        return [
            // 有庫存的產品清單（不重複）
            'products' => ProductStock::with('product:id,name,code,price')
                ->whereHas('product', fn($q) => $q->where('is_active', 1))
                ->where('qty', '>', 0)
                ->get()
                ->groupBy('product_id')
                ->map(fn($stocks) => [
                    'id'    => $stocks->first()->product_id,
                    'name'  => $stocks->first()->product->name,
                    'code'  => $stocks->first()->product->code,
                    'price' => $stocks->first()->product->price,
                ])
                ->values(),

            // 各產品的倉位庫存（給前端動態篩選用）
            'product_stocks' => ProductStock::with([
                'warehouse:id,name',
                'location:id,name,code',
            ])
                ->where('qty', '>', 0)
                ->get()
                ->map(fn($s) => [
                    'product_id'    => $s->product_id,
                    'stock_id'      => $s->id,
                    'warehouse_id'  => $s->warehouse_id,
                    'warehouse_name' => $s->warehouse->name,
                    'location_id'   => $s->location_id,
                    'location_name' => $s->location?->code ?? '未指定',
                    'qty_available' => (float) $s->qty,
                ]),
        ];
    }

    //建立
    public function store(Request $request)
    {
        $table = new Table();
        $so_no = $table->getNewNo('SO', SaleOrders::class, 'so_no');
        // ddd($so_no);
       

        return $this->storeApprovalForm($request, [
            // 建立主表與明細
            'createModel' => function ($request) use ($so_no) {
                $model = SaleOrders::create([
                    'so_no'               => $so_no,
                    'customer_name'       => $request->customer_name,
                    'customer_phone'      => $request->customer_phone,
                    'customer_address'    => $request->customer_address,
                    'order_date'         => $request->order_date,
                    'total_amount'       => $request->total_amount ?? 0,
                    'created_by'                => Auth::id(),
                    'updated_by'                => Auth::id(),
                    'dept_id'                   => $request->dept_id,

                ]);

                // 寫入明細
                foreach ($request->detail as $item) {
                    SaleOrdersDetail::create([
                        'sale_order_id'         => $model->id,
                        'product_stock_id'      => $item['stock_id'],
                        'qty_ordered'           => $item['qty_ordered'],
                        'price'                 => $item['unit_price'],
                        'subtotal'              => $item['subtotal'],
                        'remark'                => $item['remark'] ?? '',
                    ]);
                }

                //寫入附件
                if ($request->filled('attachments')) {
                    File::syncFiles($model, $request->attachments, 'sale_orders', 'attachments');
                }

                return $model;
            },
            // 自訂主旨
            'subject' => function ($model, $request) {
                return self::FLOW_TITLE . "：" . $model->so_no . " " . $model->customer_name;
            },
        ]);
    }

    //更新
    public function update(Request $formData, $uuid)
    {
        return $this->updateApprovalForm($formData, $uuid, [
            // 更新主表與明細
            'updateModel' => function ($model, $request) {
                //更新附件
                if ($request->filled('attachments')) {
                    File::syncFiles($model, $request->attachments, 'outsourcing_contract', 'attachments');
                }
            },
            
            'onStep' => [
                'START' => function ($model, $formData, $request) {
                    $this->smartUpdate($model, $formData, [
                        'in_date',
                        'remark',
                        'updated_by'  => Auth::id(),
                        'customer_name'      ,
                        'customer_phone'      ,
                        'customer_address'    ,
                        'order_date'         ,
                        'total_amount'       ,
                    ]);
                    $this->smartUpdate($model, $formData, [
                        'in_date',
                        'remark',
                        'updated_by'  => Auth::id(),
                        'customer_name'       => $request->customer_name,
                        'customer_phone'      => $request->customer_phone,
                        'customer_address'    => $request->customer_address,
                        'order_date'         => $request->order_date,
                        'total_amount'       => $request->total_amount ?? 0,
                    ]);
                    // 可以在流程開始時做些什麼
                    if ($formData->has('detail')) {
                        SaleOrdersDetail::where('sale_order_id', $model->id)->delete();
                        foreach ($formData->detail as $item) {
                             SaleOrdersDetail::create([
                                'sale_order_id'         => $model->id,
                                'product_stock_id'      => $item['stock_id'],
                                'qty_ordered'           => $item['qty_ordered'],
                                'price'                 => $item['unit_price'],
                                'subtotal'              => $item['subtotal'],
                                'remark'                => $item['remark'] ?? '',
                            ]);
                        }
                    }
                },
                ]
        ]);
    }
}
