<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\purchaseOrders;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class PurchaseController extends Controller implements HasMiddleware
{
    public const MENU_CODE = 'menu.12001.';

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
            'title' => '採購訂單',
            'stitle' => '採購訂單',
            'main' => 'procurement',
            'sub' => 'purchase',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            'ht2' => true, //兩行
            'toolbars' => 'pages/procurement/purchase/toolbar',
        ]);
    }

    public function data(Request $request)
    {
        $query = purchaseOrders::with([
            'supplier',
            'creator',
            'approvalRequest',
            'approvalStatus',
        ])->get();
        return response()->json($query);
    }
}
