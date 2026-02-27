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
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\T8Department;

class DeptController extends Controller implements HasMiddleware
{

    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.1004.view',    only: ['index', 'data']),
            new Middleware('permission:menu.1004.create',  only: ['create', 'store']),
            new Middleware('permission:menu.1004.edit',    only: ['edit', 'update']),
            new Middleware('permission:menu.1004.delete',  only: ['destroy']),
        ];
    }

    //列表
    public function index()
    {
        return view('pages.admin.dept.dept-index');
    }

    //列表資料
    public function data()
    {
        // 只撈頂層部門，並巢狀撈 children
        $departments = T8Department::select(['dept_id', 'dept_name', 'parent_dept_id'])
            ->where('dept_id', 'LIKE', 'A%')
            ->where('is_active', 1)
            ->get();

        //ddd($departments);
        // 先依 dept_id 建立索引
        $deptMap = [];
        foreach ($departments as $dept) {
            $deptMap[$dept->dept_id] = [
                'id' => $dept->dept_id,
                'dept_name' => $dept->dept_name,
                'is_active' => $dept->is_active,
                'created_at' => $dept->created_at,
                'seq' => $dept->seq,
                '_children' => [],
            ];
        }
        //ddd($deptMap);

        $rootParentId = '0001';
        // 組巢狀結構
        $tree = [];
        foreach ($departments as $dept) {
            $parentId = $dept->parent_dept_id;
            if ($parentId === $rootParentId) {
                $tree[] = &$deptMap[$dept->dept_id];
            } elseif (isset($deptMap[$parentId])) {
                $deptMap[$parentId]['_children'][] = &$deptMap[$dept->dept_id];
            }
        }

        
        // 把 root 節點也包進去
        /* if (isset($deptMap[$rootParentId])) {
            $root = $deptMap[$rootParentId];
            $root['_children'] = $tree;
            $tree = [$root];
        } */
        /* $tree = [];
        foreach ($departments as $dept) {
            $parentId = $dept->parent_dept_id;
            if ($parentId === null || $parentId === '') {
                $tree[] = &$deptMap[$dept->dept_id];
            } else {
                if (isset($deptMap[$parentId])) {
                    $deptMap[$parentId]['_children'][] = &$deptMap[$dept->dept_id];
                }
            }
        } */

        return response()->json($tree);
    }

    //新增
    public function create()
    {
        $data['isEdit'] = false;
        return view('pages.admin.dept.dept-edit', $data);
    }

    //建立
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:dept,name',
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
        return view('pages.admin.dept.dept-edit', $data);
    }

    //更新
    public function update(Request $request, $id)
    {
        $role = Role::findOrFail($id);
        $role->update([
            'name' => $request->name,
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

    //取得選單資料
    private function getFormData() {}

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
        $functionPermissions = Permission::where('type', 2)
            ->get()
            ->groupBy('module');
        //角色擁有的權限
        $rolePermissions = $role->permissions->pluck('name')->toArray();
        //dd_pre($rolePermissions);
        $actions = ['view', 'create', 'edit', 'delete', 'all_area'];
        return view('pages.admin.dept.dept-permission', compact('role', 'menus', 'functionPermissions', 'rolePermissions', 'actions'));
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
