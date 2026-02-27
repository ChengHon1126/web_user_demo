<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\StockInOrder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class StockInController extends Controller implements HasMiddleware
{
    public const MENU_CODE = 'menu.12002.';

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
            'title' => '入庫單',
            'stitle' => '入庫單',
            'main' => 'procurement',
            'sub' => 'stockin',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            'ht2' => true, //兩行
            // 'toolbars' => 'pages/procurement/stockin/toolbar',
        ]);
    }
    public function data(Request $request)
    {
        $data = StockInOrder::with([
            'details',
            'purchaseOrder',
            'creator',
            'approvalRequest',
            'approvalStatus',
        ])->get();

        // ddd($data);
        return response()->json($data);
    }
}
