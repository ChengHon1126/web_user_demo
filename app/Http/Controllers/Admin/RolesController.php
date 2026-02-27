<?php
/*
    角色管理
    @author Zeke
    @date 2025-07-28
*/

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\Roles;
use App\Models\Menu;
use App\Models\MenuSub;

class RolesController extends Controller implements HasMiddleware
{

    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.1003.view',    only: ['index', 'data']),
            new Middleware('permission:menu.1003.create',  only: ['create', 'store']),
            new Middleware('permission:menu.1003.edit',    only: ['edit', 'update']),
            new Middleware('permission:menu.1003.delete',  only: ['destroy']),
        ];
    }

    //列表
    public function index()
    {
        return view('pages.admin.roles.roles-index');
    }

    //列表資料
    public function data()
    {
        $data = DB::table('roles')
            ->leftJoin('model_has_roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->leftJoin('users', 'users.id', '=', 'model_has_roles.model_id')
            ->leftJoin('t8_person', 'users.account_id', '=', 't8_person.person_id')
            ->select('roles.*', DB::raw('COUNT(CASE WHEN model_has_roles.role_id IS NOT NULL AND t8_person.dimission_date IS NULL THEN 1 END) as users_count'))
            ->groupBy('roles.id')
            ->get();
        return response()->json($data);
    }

    //新增
    public function create()
    {
        $data['isEdit'] = false;
        return view('pages.admin.roles.roles-edit', $data);
    }

    //建立
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:roles,name',
        ]);
        Role::create([
            'name' => $request->name,
            'guard_name' => 'web',
            'created_by' => Auth::user()->account_id,
            'updated_by' => Auth::user()->account_id,
        ]);
        return response()->json(['success' => true]);
    }

    //編輯
    public function edit($id)
    {
        $role = Role::findOrFail($id);
        $data['isEdit'] = true;
        $data['data'] = $role;
        return view('pages.admin.roles.roles-edit', $data);
    }

    //更新
    public function update(Request $request, $id)
    {
        $role = Role::findOrFail($id);
        $role->update([
            'remark' => $request->remark,
            'updated_by' => Auth::user()->account_id,
        ]);
        return response()->json(['success' => true]);
    }

    //刪除
    public function destroy($id)
    {
        try {
            Role::where('id', $id)->delete();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '刪除失敗：' . $e->getMessage()
            ], 500);
        }
    }

    //角色權限設定
    public function editPermissions(Role $role)
    {
        //選單權限
        $menus = Menu::with([
            'menuSubs' => function ($q) {
                $q->orderBy('sub_seq');
            }
        ])->orderBy('menu_seq')->get();
        //功能權限
        $functions = Permission::where('type', 2)->get();
        //角色擁有的權限
        $hasPermissions = $role->permissions->pluck('name')->toArray();
        $actions = ['view', 'create', 'edit', 'delete', 'all_area'];
        return view('pages.admin.roles.roles-permission', compact('role', 'menus', 'functions', 'hasPermissions', 'actions'));
    }

    // 更新角色權限
    public function updatePermissions(Request $request, Role $role)
    {
        $request->validate([
            'permissions' => 'array',
            'permissions.*' => 'string'
        ]);

        // 同步權限（使用權限名稱）
        $permissions = $request->permissions ?? [];
        $role->syncPermissions($permissions);

        return response()->json([
            'success' => true,
            'message' => '權限設定已更新'
        ]);
    }
}
