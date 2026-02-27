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
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use App\Actions\Common\File;
use App\Actions\Common\Table;
use App\Enums\Area;
use App\Http\Resources\FileResource;
use App\Models\Location;
use App\Models\Product;
use App\Models\purchaseOrders;
use App\Models\purchaseOrdersDetail;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PurchaseOrdersController extends FlowController implements HasMiddleware
{
    const FLOW_SLUG   = 'PurchaseOrders';
    const FLOW_HEIGHT = '260px';
    const FLOW_SCROLL = false;
    const FLOW_TITLE  = '採購單流程';
    const FLOW_VIEW   = 'pages.approval.purchase_orders.index';
    const FLOW_JS     = 'approval/purchase_orders';

    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.12001.view',    only: ['index']),
            new Middleware('permission:menu.12001.create',  only: ['create', 'store']),
            new Middleware('permission:menu.12001.edit',    only: ['edit', 'update']),
            new Middleware('permission:menu.12001.delete',  only: ['destroy']),
        ];
    }

    //顯示
    public function show($id)
    {
        $model = purchaseOrders::with(
            [
                'details' => function ($query) {
                    $query->with(['product', 'location']);
                },
                'attachments',
                'creator'
            ]
        )->where('id', $id)->firstOrFail();
        // ddd($model);
        extract($this->get_form_data());
        $details = $model->details->map(function ($detail) {
            $detail->over_cost = $detail->over_cost == 1 ? '是' : '否';
            return $detail;
        });
        return $this->showApprovalForm($model, [
            'mainData' => [
                'po_no'               => $model->po_no,
                'area_name'            => Area::txtShort($model->creator?->area_no),
                'created_by'                => $model->created_by,
                'created_at'                => $model->created_at,
                'order_date'                   => $model->order_date,
                'expected_date'                => $model->expected_date,
                'creator_dept_name'         => User::find($model->created_by)?->department?->dept_name ?? '',
                'attachments'           => FileResource::collection($model->attachments),
                'total_amount'          => $model->total_amount,
                'supplier_id'           => $model->supplier_id,
                'total'
            ],

            'options' => [
                'product' => $product,
                'location' => $location,
                'supplier' => $supplier,
            ],
            'detailItems'   => $model->details,
        ]);
    }

    //新增
    public function create(Request $request)
    {
        // $contract_no = '123';
        extract($this->get_form_data());
        $user = auth()->user();
        return $this->createApprovalForm([
            //主資料
            'mainData' => [
                'area_no' => $user->area_no,
                'area_name' => Area::txtShort($user->area_no),
                'creator'       => $user->name . '(' . $user->account_id . ')',
                'order_date' => now()->format('Y-m-d'),
                'expected_date' => now()->addDays(7)->format('Y-m-d'),
                // 'contract_no' => $contract_no,
            ],
            'options' => [
                'product' => $product,
                'location' => $location,
                'supplier' => $supplier,
            ],
            //明細資料
            'detailItems'   => [],
            'isCompleted' => false,  // 新建時永遠是 false
        ]);
    }

    //取得表單資料
    protected function get_form_data()
    {
        return [
            // 取得產品的ID、名稱和單價
            'product' => Product::where('is_active', 1)
                ->select('id', 'name', 'code', 'price')
                ->get(),
            'location' => Location::where('is_active', 1)
                ->select('id', 'name')
                ->get(),
            'supplier' => Supplier::where('is_active', 1)
                ->select('id', 'code', 'name')
                ->get(),
        ];
    }

    //建立
    public function store(Request $request)
    {
        $table = new Table();
        $po_no = $table->getNewNo('PO', purchaseOrders::class, 'po_no');
        // ddd($po_no);

        return $this->storeApprovalForm($request, [
            'createModel' => function ($request) use ($po_no) {
                $model = purchaseOrders::create([
                    'po_no'              => $po_no, // 使用生成的合約編號
                    'supplier_id'       => $request->supplier_id,
                    'order_date'        => $request->order_date,
                    'expected_date'     => $request->expected_date,
                    'total_amount'      => $request->total_amount ?? 0,
                    'created_by'        => Auth::id(),
                    'created_at'        => now(),
                    'updated_by'        => Auth::id(),
                    'updated_at'        => now(),
                ]);
                // 寫入明細
                if ($request->has('detail')) {
                    foreach ($request->detail as $item) {
                        purchaseOrdersDetail::create([
                            'purchase_order_id'      => $model->id,
                            'product_id'      => $item['code'] ?? null,
                            'location_id'    => $item['location_id'] ?? null,
                            'qty_ordered'    => $item['qty_ordered'] ?? 0,
                            'price'          => $item['price'] ?? 0,  // ✅ 使用 price
                            'subtotal'       => $item['subtotal'] ?? 0,
                        ]);
                    }
                }

                // 寫入附件
                if ($request->filled('attachments')) {
                    File::syncFiles($model, $request->attachments, 'purchase_orders', 'attachments');
                }

                return $model;
            },
            'subject' => function ($model, $request) {
                return self::FLOW_TITLE . "：" . $model->po_no . " " . $model->custom;
            },
        ]);
    }

    //更新
    public function update(Request $formData, $uuid)
    {
        return $this->updateApprovalForm($formData, $uuid);
        // , [
        //     // 更新主表與明細
        //     'updateModel' => function ($model, $request) {
        //         //智能更新主表
        //         $this->smartUpdate($model, $request, [
        //             'outsourcing_contract_no',
        //             'total_cost',
        //             'total_without_tax',
        //             'total_with_tax',
        //             'address',
        //             'total_over_price',
        //             'total_over_cost',
        //             'remark',
        //             'BizPartnerId',
        //             'BizPartnerName',
        //             'LinkMan',
        //             'WorkTelNo',
        //             'ContactAddress',
        //         ]);
        //         // 更新明細
        //         if ($request->has('detail')) {
        //             purchaseOrdersDetail::where('parent_id', $model->id)->delete();
        //             foreach ($request->detail as $item) {
        //                 purchaseOrdersDetail::create([
        //                     'parent_id'             => $model->id,
        //                     'wip_id'                => $item['wip_id'],
        //                     'facility_no'           => $item['facility_no'],
        //                     'spec'                  => $item['spec'],
        //                     'renovate_name'         => $item['renovate_name'],
        //                     'type'                  => $item['type'],
        //                     'price_without_tax'     => $item['price_without_tax'],
        //                     'price_with_tax'        => $item['price_with_tax'],
        //                     'cost_limit'            => $item['cost_limit'],
        //                     'over_cost'             => $item['over_cost'] == '是' ? 1 : 0,
        //                     'first_payment'         => $item['first_payment'],
        //                     'first_payment_amount'  => $item['first_payment_amount'],
        //                     'second_payment'        => $item['second_payment'],
        //                     'second_payment_amount' => $item['second_payment_amount'],
        //                     'third_payment'         => $item['third_payment'],
        //                     'third_payment_amount'  => $item['third_payment_amount'],
        //                 ]);
        //             }
        //         }
        //         //更新附件
        //         if ($request->filled('attachments')) {
        //             File::syncFiles($model, $request->attachments, 'outsourcing_contract', 'attachments');
        //         }
        //     },
        // ]);
    }
}
