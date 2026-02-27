<?php
/*
    帳號管理
    @author Zeke
    @date 2025-07-20
*/

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Menu;
use App\Models\MenuSub;
use App\Models\User;
use App\Models\T8Department;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class MenuController extends Controller implements HasMiddleware
{

    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.1001.view',    only: ['index', 'data']),
            new Middleware('permission:menu.1001.create',  only: ['create', 'store']),
            new Middleware('permission:menu.1001.edit',    only: ['edit', 'update']),
            new Middleware('permission:menu.1001.delete',  only: ['destroy']),
        ];
    }

    //列表
    public function index()
    {
        return view('pages.admin.menu.menu-index');
    }

    //列表資料
    public function data()
    {

        $menus = Menu::with([
            'menuSubs' => function ($q) {
                $q->orderBy('sub_seq');
            },
            'menuSubs.maintainer' // 預載入子選單的 maintainer
        ])->orderBy('menu_seq')->get();

        $data = $menus->map(function ($menu) {
            return [
                'id' => 'menu_' . $menu->menu_id,
                'name' => $menu->menu_name,
                'path' => $menu->menu_path,
                'seq' => $menu->menu_seq,
                'created_at' => $menu->created_at,
                'type' => 'main',
                '_children' => $menu->menuSubs->map(function ($sub) {
                    return [
                        'id' => $sub->id,
                        'name' => $sub->sub_name,
                        'path' => $sub->sub_path,
                        'seq' => $sub->sub_seq,
                        'created_at' => $sub->created_at,
                        'maintainer' => $sub->maintainer_name,
                        'type' => 'sub'
                    ];
                }),
            ];
        });
        return response()->json($data);
    }

    //新增
    public function create()
    {
        $data = $this->getFormData();
        $data['isEdit'] = false;
        return view('pages.admin.menu.menu-edit', $data);
    }

    //建立
    public function store(Request $request)
    {
        /* $request->validate([
            'parent' => 'required|exists:menu,menu_id',
            'name' => 'required|unique:roles,name',
        ]); */
        if (trim($request->parent) == '-1') {
            // 新增主選單
            /* $maxSeq = Menu::max('menu_seq');
            $newSeq = $maxSeq ? $maxSeq + 1 : 1; */
            Menu::create([
                'menu_name' => $request->name,
                'menu_path' => $request->path,
                'menu_seq'  => $request->seq,
                'created_at' => now(),
                'updated_at' => now(),
                'type' => 'main'
            ]);
        } else {
            // 新增子選單
            /* $maxSeq = MenuSub::where('menu_id', $request->parent)->max('sub_seq');
            $newSeq = $maxSeq ? $maxSeq + 1 : 1; */
            MenuSub::create([
                'menu_id'   => $request->parent,
                'sub_name'  => $request->name,
                'sub_path'  => $request->path,
                'sub_seq'   => $request->seq,
                'created_at' => now(),
                'updated_at' => now(),
                'maintainer_id' => $request->maintainer,
                'type' => 'sub'
            ]);
        }
        return response()->json(['success' => true]);
    }

    //編輯
    public function edit($id)
    {
        $data = $this->getFormData();

        // 判斷是主選單還是子選單
        if (str_starts_with($id, 'menu_')) {
            // 主選單：ID 格式為 'menu_1'
            $menuId = str_replace('menu_', '', $id);
            $menu = Menu::findOrFail($menuId);
            $data['data'] = (object) [
                'id' => $menu->menu_id,
                'name' => $menu->menu_name,
                'path' => $menu->menu_path,
                'seq' => $menu->menu_seq,
                'parent_id' => null, // 主選單沒有父層
                'maintainer_id' => null, // 主選單不用維護人
                'type' => 'main'
            ];
        } else {
            // 子選單：ID 為純數字
            $menuSub = MenuSub::findOrFail($id);
            $data['data'] = (object) [
                'id' => $menuSub->id,
                'name' => $menuSub->sub_name,
                'path' => $menuSub->sub_path,
                'seq' => $menuSub->sub_seq,
                'parent_id' => $menuSub->menu_id,
                'maintainer_id' => $menuSub->maintainer_id,
                'type' => 'sub'
            ];
        }
        $data['isEdit'] = true;
        return view('pages.admin.menu.menu-edit', $data);
    }

    //更新
    public function update(Request $request, $id)
    {
        /* 
        $request->validate([
            'name' => 'required|string|max:255',
            'path' => 'required|string|max:255',
            'parent' => 'required',
            'maintainer' => 'nullable|exists:persons,person_id',
        ]); */

        try {
            if (!$request->parent) {
                // 主選單
                $menuId = str_replace('menu_', '', $id);
                Menu::where('menu_id', $menuId)->update([
                    'menu_name' => $request->name,
                    'menu_path' => $request->path,
                    'menu_seq'  => $request->seq,
                ]);
            } else {
                // 子選單
                MenuSub::where('id', $id)->update([
                    'menu_id' => $request->parent,
                    'sub_name' => $request->name,
                    'sub_path' => $request->path,
                    'sub_seq'  => $request->seq,
                    'maintainer_id' => $request->maintainer,
                ]);
            }

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '更新失敗：' . $e->getMessage()
            ], 500);
        }
    }

    //刪除
    public function destroy($id)
    {
        try {
            if (str_starts_with($id, 'menu_')) {
                // 刪除主選單
                $menuId = str_replace('menu_', '', $id);
                Menu::where('menu_id', $menuId)->delete();
            } else {
                // 刪除子選單
                MenuSub::where('id', $id)->delete();
            }
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '刪除失敗：' . $e->getMessage()
            ], 500);
        }
    }

    //取得選單資料
    private function getFormData()
    {
        //父層選單
        $menus = Menu::orderBy('menu_seq')->get();
        //目前維護人(資訊處)
        $department = T8Department::find('A203');
        $users = $department->persons()->whereNull('dimission_date')->get();
        return compact('menus', 'users');
    }


    public function editRole($id)
    {
        $actions = ['view', 'create', 'edit', 'delete', 'all_area'];
        $actionsLabel = ['view' => '查看', 'create' => '新增', 'edit' => '編輯', 'delete' => '刪除'];
        $permissions = [];
        foreach ($actions as $action) {
            $permName = "menu.$id.$action";
            // 取得有這個權限的所有角色
            $permission = Permission::where('name', $permName)->first();
            $roleIds = $permission ? $permission->roles()->pluck('id')->toArray() : [];
            $permissions[$action] = $roleIds;
        }
        //ddd($permissions);
        $menuSub = MenuSub::select('sub_name')->where('id', $id)->first();
        $roles = Role::where('name', '!=', '超級管理員')->get();
        return view('pages.admin.menu.menu-role', compact('id', 'roles', 'permissions', 'actionsLabel', 'menuSub'));
    }

    public function updateRole(Request $request, $id)
    {
        $actions = ['view', 'create', 'edit', 'delete', 'all_area'];
        foreach ($actions as $action) {
            $permName = "menu.$id.$action";
            $permission = Permission::where('name', $permName)->first();
            // 更新角色關聯
            $roleIds = $request->input("roles.$action", []);
            if ($permission) {
                // 轉成角色名稱陣列
                $roleNames = Role::whereIn('id', $roleIds)->pluck('name')->toArray();
                $permission->syncRoles($roleNames);
            }
        }
        return response()->json(['success' => true]);
    }
}
