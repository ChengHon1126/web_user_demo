<?php

namespace App\Http\Controllers\Finance;

use App\Actions\Common\Table;
use App\Http\Controllers\Controller;
use App\Models\WMS\AccountReceivableMaintainance;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class MaintenanceReceiptsController extends Controller implements HasMiddleware
{
    public const MENU_CODE = 'menu.11006.';

    public static function middleware(): array
    {
        return [
            new Middleware('permission:' . self::MENU_CODE . 'view',    only: ['index']),

        ];
    }


    public function index()
    {
        return view("partials.table", [
            'title' => '保養收款明細',
            'stitle' => '保養收款明細',
            'main' => 'finance',
            'sub' => 'maintenance_receipts',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            'date' => true,
        ]);
    }
    public function data(Request $request)
    {
        [$start, $end] = Table::getRange($request);
        $dataType = $request->input('dataType', 'All');
        $user = auth()->user();

        $all_permission = $user->getAllPermissions()->filter(function ($item) {
            return $item->name === self::MENU_CODE . 'all_area';
        })->count() > 0;
        $query = AccountReceivableMaintainance::with([
            'contract' => function ($q) {
                $q->with([
                    'new_contractor_v2' => function ($q2) {
                        $q2->with('department')->select('account_id', 'name');
                    },
                    'old_contractor_v2' => function ($q2) {
                        $q2->with('department')->select('account_id', 'name');
                    }
                ])->select('contract_no', 'company', 'salesperson', 'new_salesperson');
            }
        ])
            ->select(
                'BillNo',
                DB::raw('SUM(received_amount) as total_received_amount'),
                'received_date'
            )
            ->whereBetween('received_date', [$start, $end])
            ->groupBy('BillNo', 'received_date');
        $data = $query->get()->map(function ($item) {
            return [
                'contract_no' => $item->BillNo,
                'total_received_amount' => $item->total_received_amount,
                'received_date' => $item->received_date,
                'company' => $item->contract->company ?? '',
                'sale_id' => $item->contract->new_salesperson ?? $item->contract->salesperson ?? '',
                'sale_name' => $item->contract->new_contractor_v2->name ?? $item->contract->old_contractor_v2->name ?? '',
                'depart' => $item->contract->new_contractor_v2->department->dept_name ?? $item->contract->old_contractor_v2->department->dept_name ?? '',
            ];
        });
        // ddd($data);
        return response()->json($data);
    }
}
