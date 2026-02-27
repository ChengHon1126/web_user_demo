<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class InventoryDetailController extends Controller implements HasMiddleware
{
    public const MENU_CODE = 'menu.12004.';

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
            'title' => '庫存明細',
            'stitle' => '庫存明細',
            'main' => 'procurement',
            'sub' => 'inventory_detail',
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
        // $query = purchaseOrders::with([
        //     'supplier',
        //     'creator',
        //     'approvalRequest',
        //     'approvalStatus',
        // ])->get();
        // return response()->json($query);
    }
}
