<?php
/*
    供應商主檔
    @author Eric
    @date 2025-01-XX
*/

namespace App\Http\Controllers\Basic;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use App\Models\Supplier;

class SupplierMainController extends Controller implements HasMiddleware
{

    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.12005.view',    only: ['index']),
        ];
    }

    //列表
    public function index()
    {
        return view("partials.table", [
            'title' => '供應商主檔',
            'stitle' => '供應商主檔',
            'main' => 'basic',
            'sub' => 'supplier_main',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            'toolbars' => 'pages/basic/supplier_main/toolbar',
        ]);
    }

    //列表資料
    public function data(Request $request)
    {

        $data = Supplier::withTrashed()->get();
        // ddd($data);
        return response()->json($data);
    }
    public function create($id = null)
    {
        $data = null;
        $isEdit = false;

        if ($id) {
            $data = Supplier::withTrashed()->findOrFail($id);
            $isEdit = true;
        }

        return view('pages.basic.supplier_main.create', [
            'isEdit' => $isEdit,
            'data'   => $data,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'    => 'required|string|max:100',
            'contact' => 'required|string|max:50',
            'email'   => 'nullable|email',
            'phone'   => 'nullable|string|max:20',
            'address' => 'nullable|string',
        ]);
        // ddd('123');
        $id = $request->input('fid');
        if ($id) {
            Supplier::where('id', $id)->update([
                'name'       => $request->name,
                'contact'    => $request->contact,
                'email'      => $request->email,
                'phone'      => $request->phone,
                'address'    => $request->address,
                'is_active'  => $request->is_active,
                'updated_by' => auth()->id(),
            ]);
            return response()->json(['success' => true, 'message' => '更新成功'], 200);
        }
        // 1. 先檢查重複
        $exists = Supplier::withTrashed()
            ->where('name', $request->name)
            ->first();

        if ($exists) {
            if ($exists->deleted_at) {
                return response()->json(['message' => '此供應商已被停用，請聯絡管理員'], 422);
            }
            return response()->json(['message' => '此供應商名稱已存在'], 422);
        }
        // 自動產生編號
        $latest = Supplier::withTrashed()
            ->where('code', 'like', 'S%')
            ->orderByRaw('CAST(SUBSTRING(code, 2) AS UNSIGNED) DESC')
            ->first();

        $number = $latest ? intval(substr($latest->code, 1)) + 1 : 1;
        $code = 'S' . str_pad($number, 4, '0', STR_PAD_LEFT);

        // 確保編號不重複
        while (Supplier::withTrashed()->where('code', $code)->exists()) {
            $number++;
            $code = 'S' . str_pad($number, 4, '0', STR_PAD_LEFT);
        }
        Supplier::create([
            'code'    => $code,
            'name'    => $request->name,
            'contact' => $request->contact,
            'email'   => $request->email,
            'phone'   => $request->phone,
            'address' => $request->address,
        ]);

        return response()->json(['success' => true, 'message' => '新增成功', 'code' => $code], 201);
    }
}
