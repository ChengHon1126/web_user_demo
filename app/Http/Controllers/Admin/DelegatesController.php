<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Delegate;
use App\Models\DelegateScope;
use App\Models\Menu;
use App\Models\T8Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DelegatesController extends Controller
{
    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.1007.view',    only: ['index', 'data']),
            new Middleware('permission:menu.1007.create',  only: ['create', 'store']),
            new Middleware('permission:menu.1007.edit',    only: ['edit', 'update']),
            new Middleware('permission:menu.1007.delete',  only: ['destroy']),
        ];
    }
    //列表
    public function index()
    {
        return view("partials.table", [
            'title' => '職務代理管理',
            'main' => 'admin',
            'sub' => 'delegates',
            'type' => 'list',
            'filter' => ['header'],
            'border' => true,//邊框
            'strip' => true,//斑馬紋
            'create' => '新增代理',
        ]);
    }
    //列表資料
    public function data(Request $request)
    {
        $query = Delegate::with([
            'originalUser',
            'delegateUser',
            'createdBy',
            'updatedBy',
            'scopes.menuSub.menu'
        ]);
        // 是否有效過濾 (is_valid=1 有效, is_valid=0 無效)
        $isValidParam = $request->query('is_valid');
        $today = now()->toDateString();
        if ($isValidParam === '1') {
            $query->whereDate('start_date', '<=', $today)
                  ->where(function($q) use ($today) {
                      $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today);
                  });
        } elseif ($isValidParam === '0') {
            $query->where(function($q) use ($today) {
                $q->whereDate('start_date', '>', $today)
                  ->orWhere(function($qq) use ($today) {
                      $qq->whereNotNull('end_date')->whereDate('end_date', '<', $today);
                  });
            });
        }
        $data = $query->orderBy('created_at', 'desc')->get();
        $data->each(function ($delegate) use ($today) {
            $valid = $delegate->start_date && $delegate->start_date->format('Y-m-d') <= $today
                && (is_null($delegate->end_date) || $delegate->end_date->format('Y-m-d') >= $today);
            $delegate->is_valid = $valid; // 布林
            $delegate->is_valid_label = $valid ? '有效' : '無效';
            $delegate->scope_description = $this->getScopeDescription($delegate);
            // 計算主範圍類型
            $scopeTypes = $delegate->scopes->pluck('scope_type')->unique();
            if ($scopeTypes->contains('all')) {
                $delegate->scope_type = 'all';
            } elseif ($scopeTypes->contains('menu_sub')) {
                $delegate->scope_type = 'menu_sub';
            } elseif ($scopeTypes->contains('permission')) {
                $delegate->scope_type = 'permission';
            } elseif ($scopeTypes->contains('department')) {
                $delegate->scope_type = 'department';
            } else {
                $delegate->scope_type = null; // 無任何範圍 (防呆)
            }
        });

        return response()->json($data);
    }
    //新增
    public function create() {
        // 取得活躍使用者清單
        $users = User::getActiveUsers(['id', 'account_id', 'name'])
            ->sortBy('account_id');
        // 取得選單清單（含子選單）
        $menus = Menu::with(['menuSubs' => function($q) {
            $q->orderBy('sub_seq');
        }])->orderBy('menu_seq')->get();

        // 取得部門清單 - 只取代碼以A開頭的部門
        $departments = T8Department::where('dept_id', 'LIKE', 'A%')
            ->orderBy('dept_id')
            ->get();
        return view('pages.admin.delegates.delegates-edit', [
            'isEdit' => false,
            'users' => $users,
            'menus' => $menus,
            'departments' => $departments,
            'scopeType' => 'all',
            'permissionNames' => [],
        ]);
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // 先進行基本驗證
        try {
            $validated = $request->validate([
                'original_user_id' => 'required|exists:users,id',
                'delegate_user_id' => 'required|exists:users,id|different:original_user_id',
                'start_date' => 'required|date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
                'reason' => 'required|string|max:500',
                'scope_type' => 'required|in:all,menu_sub,permission,department',
                'menu_sub_ids' => 'nullable|array',
                'menu_sub_ids.*' => 'nullable|exists:menu_sub,id',
                'permission_names' => 'nullable|array',
                'permission_names.*' => 'nullable|string',
                'department_ids' => 'nullable|array',
                'department_ids.*' => 'nullable|exists:t8_department,dept_id',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors()
            ], 422);
        }

        // 自定義驗證邏輯
        $customValidation = $this->validateScopeData($request);
        if (!$customValidation['valid']) {
            return response()->json([
                'success' => false,
                'message' => $customValidation['message']
            ], 422);
        }

        try {
            DB::beginTransaction();

            // 建立代理記錄
            $delegate = Delegate::create([
                'original_user_id' => $request->original_user_id,
                'delegate_user_id' => $request->delegate_user_id,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date ?: null,
                'reason' => $request->reason,
                'created_by' => auth()->id(),
            ]);

            // 建立代理範圍
            $this->createDelegateScopes($delegate, $request);

            DB::commit();
            return response()->json(['success' => true]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => '儲存失敗：' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $data = Delegate::with(['originalUser', 'delegateUser', 'scopes.menuSub', 'scopes.department'])
            ->findOrFail($id);

        // 取得活躍使用者清單
        $users = User::getActiveUsers(['id', 'account_id', 'name'])
            ->sortBy('account_id');
        // 取得選單清單（含子選單）
        $menus = Menu::with(['menuSubs' => function($q) {
            $q->orderBy('sub_seq');
        }])->orderBy('menu_seq')->get();

        // 取得部門清單 - 只取代碼以A開頭的部門
        $departments = T8Department::where('dept_id', 'LIKE', 'A%')
            ->orderBy('dept_id')
            ->get();
        // 決定 scopeType 順序：all > menu_sub > permission > department
        $scopeType = 'all';
        if ($data->scopes->where('scope_type','all')->count() > 0) {
            $scopeType = 'all';
        } elseif ($data->scopes->where('scope_type','menu_sub')->count() > 0) {
            $scopeType = 'menu_sub';
        } elseif ($data->scopes->where('scope_type','permission')->count() > 0) {
            $scopeType = 'permission';
        } elseif ($data->scopes->where('scope_type','department')->count() > 0) {
            $scopeType = 'department';
        }
        $permissionNames = $scopeType === 'permission'
            ? $data->scopes->where('scope_type','permission')->pluck('permission_name')->filter()->values()->toArray()
            : [];
        return view('pages.admin.delegates.delegates-edit', [
            'isEdit' => true,
            'data' => $data,
            'users' => $users,
            'menus' => $menus,
            'departments' => $departments,
            'scopeType' => $scopeType,
            'permissionNames' => $permissionNames,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        // 先進行基本驗證
        try {
            $validated = $request->validate([
                'original_user_id' => 'required|exists:users,id',
                'delegate_user_id' => 'required|exists:users,id|different:original_user_id',
                'start_date' => 'required|date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
                'reason' => 'required|string|max:500',
                'scope_type' => 'required|in:all,menu_sub,permission,department',
                'menu_sub_ids' => 'nullable|array',
                'menu_sub_ids.*' => 'nullable|exists:menu_sub,id',
                'permission_names' => 'nullable|array',
                'permission_names.*' => 'nullable|string',
                'department_ids' => 'nullable|array',
                'department_ids.*' => 'nullable|exists:t8_department,dept_id',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors()
            ], 422);
        }

        // 自定義驗證邏輯
        $customValidation = $this->validateScopeData($request);
        if (!$customValidation['valid']) {
            return response()->json([
                'success' => false,
                'message' => $customValidation['message']
            ], 422);
        }

        try {
            DB::beginTransaction();

            $delegate = Delegate::findOrFail($id);

            // 更新代理記錄
            $delegate->update([
                'original_user_id' => $request->original_user_id,
                'delegate_user_id' => $request->delegate_user_id,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date ?: null,
                'reason' => $request->reason,
                'updated_by' => auth()->id(),
            ]);

            // 刪除原有範圍，重新建立
            $delegate->scopes()->delete();
            $this->createDelegateScopes($delegate, $request);

            DB::commit();
            return response()->json(['success' => true]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => '更新失敗：' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $delegate = Delegate::findOrFail($id);
            $delegate->deleted_by = auth()->id();
            $delegate->save();
            $delegate->delete(); // 軟刪除

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '刪除失敗：' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 驗證範圍資料
     */
    private function validateScopeData(Request $request): array
    {
        $scopeType = $request->scope_type;

        switch ($scopeType) {
            case 'menu_sub':
                if (!$request->menu_sub_ids || empty($request->menu_sub_ids)) {
                    return [
                        'valid' => false,
                        'message' => '指定功能代理必須至少選擇一個功能'
                    ];
                }
                break;
            case 'permission':
                if (!$request->permission_names || empty(array_filter($request->permission_names))) {
                    return [
                        'valid' => false,
                        'message' => '指定權限代理必須至少輸入一個權限名稱'
                    ];
                }
                break;
            case 'department':
                if (!$request->department_ids || empty($request->department_ids)) {
                    return [
                        'valid' => false,
                        'message' => '指定部門主管代理必須至少選擇一個部門'
                    ];
                }
                break;
        }

        return ['valid' => true];
    }

    /**
     * 建立代理範圍
     */
    private function createDelegateScopes(Delegate $delegate, Request $request)
    {
        $scopeType = $request->scope_type;

        switch ($scopeType) {
            case 'all':
                DelegateScope::create([
                    'delegate_id' => $delegate->id,
                    'scope_type' => 'all',
                    'description' => '全權代理',
                    'created_by' => auth()->id(),
                ]);
                break;

            case 'menu_sub':
                if ($request->menu_sub_ids) {
                    foreach ($request->menu_sub_ids as $menuSubId) {
                        DelegateScope::create([
                            'delegate_id' => $delegate->id,
                            'scope_type' => 'menu_sub',
                            'menu_sub_id' => $menuSubId,
                            'created_by' => auth()->id(),
                        ]);
                    }
                }
                break;

            case 'permission':
                if ($request->permission_names) {
                    foreach ($request->permission_names as $permissionName) {
                        if (!empty(trim($permissionName))) {
                            DelegateScope::create([
                                'delegate_id' => $delegate->id,
                                'scope_type' => 'permission',
                                'permission_name' => trim($permissionName),
                                'created_by' => auth()->id(),
                            ]);
                        }
                    }
                }
                break;
            case 'department':
                if ($request->department_ids) {
                    foreach ($request->department_ids as $departmentId) {
                        DelegateScope::create([
                            'delegate_id' => $delegate->id,
                            'scope_type' => 'department',
                            'department_id' => $departmentId,
                            'created_by' => auth()->id(),
                        ]);
                    }
                }
                break;
        }
    }

    /**
     * 取得範圍描述
     */
    private function getScopeDescription(Delegate $delegate): string
    {
        if ($delegate->isFullScopeDelegate()) {
            return '全權代理';
        }

        $descriptions = [];

        // 子選單範圍
        $menuSubScopes = $delegate->scopes()->where('scope_type', 'menu_sub')->with('menuSub.menu')->get();
        foreach ($menuSubScopes as $scope) {
            if ($scope->menuSub && $scope->menuSub->menu) {
                $descriptions[] = "{$scope->menuSub->sub_name}";
            }
        }
        // 權限範圍
        $permissionScopes = $delegate->scopes()->where('scope_type', 'permission')->get();
        foreach ($permissionScopes as $scope) {
            $descriptions[] = "{$scope->permission_name}";
        }
        // 部門主管範圍
        $departmentScopes = $delegate->scopes()->where('scope_type', 'department')->with('department')->get();
        foreach ($departmentScopes as $scope) {
            if ($scope->department) {
                $descriptions[] = "{$scope->department->dept_name}";
            }
        }
        return empty($descriptions) ? '無特定範圍' : implode('；', $descriptions);
    }
}
