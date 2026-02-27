<?php

namespace App\Http\Controllers\Sales;

use App\Actions\Common\Table;
use App\Http\Controllers\Controller;
use App\Models\SaleOrders;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class SaleController extends Controller implements HasMiddleware
{
    public const MENU_CODE = 'menu.3001.';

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
            'title' => '銷售訂單',
            'stitle' => '銷售訂單',
            'main' => 'sales',
            'sub' => 'sale_orders',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            'date' => true,
            'ht2' => true, //兩行
            'toolbars' => 'pages/sale/sale_orders/toolbar',
        ]);
    }

    public function data(Request $request)
    {
        [$start, $end] = Table::getRange($request);

        $datas = SaleOrders::with([
            'details',
            'creator',
            'approvalRequest',
            'approvalStatus',
        ])
            ->whereBetween('order_date', [$start, $end])
            ->orderBy('id', 'desc')->get();
        return response()->json($datas);
    }
}