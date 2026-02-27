<?php

/*
    帳號管理
    @author Zeke
    @date 2025-07-20
*/

namespace App\Http\Controllers\Admin;

use App\Enums\Area;
use App\Http\Controllers\Controller;
use App\Models\T8Person;
use App\Models\User;
use App\Services\User\UserDataService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Spatie\Permission\Models\Role;

class UsersController extends Controller implements HasMiddleware
{
    // 權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.1002.view', only: ['index', 'data']),
            new Middleware('permission:menu.1002.create', only: ['create', 'store']),
            new Middleware('permission:menu.1002.edit', only: ['edit', 'update']),
            new Middleware('permission:menu.1002.delete', only: ['destroy']),
        ];
    }

    // 列表
    public function index()
    {
        return view('partials.table', [
            'title' => '帳號管理',
            'main' => 'admin',
            'sub' => 'users',
            'filter' => ['header', 'excel'],
            'date' => false, // 日期
            'border' => true, // 邊框
            'strip' => true, // 斑馬紋
            'ht2' => true, // 兩行
            'toolbars' => 'pages/admin/users/toolbar', // 工具列
        ]);
    }

    // 列表資料
    public function data(UserDataService $service)
    {
        return response()->json($service->getUserListData());
}

    // 新增
    public function create($id)
    {
        $data = $this->getFormData();
        if ($id == 0) {
            $data['isEdit'] = true;
            $data['depart'] = DB::table('t8_department')->pluck('dept_name', 'dept_id')->toArray();
            $data['post'] = DB::table('t8_post')->pluck('post_name', 'post_id')->toArray();
            // $memberIds = User::getUsersWithAreas();

            return view('pages.admin.users.users-create', $data);
        } else {
            $data['data'] = DB::table('t8_person')->where('person_id', $id)->first();
            $data['isEdit'] = false;
            $memberIds = User::getUsersWithAreas();

            return view('pages.admin.users.users-edit', $data);
        }

        // ddd($memberIds);
    }

    // 建立
    public function store(Request $request)
    {
        try {
            $userT8 = DB::table('t8_person')->where('person_id', $request->account_id)->first();
            $user = User::create([
                'account_id' => $request->account_id,
                'name' => $userT8->person_name,
                'email' => '',
                'password' => bcrypt($request->password),
                'created_by' => Auth::user()->account_id,
                'updated_by' => Auth::user()->id,
                'is_sales' => $request->has('is_sales') ? 1 : 0,
                'is_warehouse' => $request->has('is_warehouse') ? 1 : 0,
                'is_surveyor' => $request->has('is_surveyor') ? 1 : 0,
                'is_maintenance' => $request->has('is_maintenance') ? 1 : 0,
            ]);

            // 角色權限
            $roleNames = Role::whereIn('id', $request->roles)->pluck('name')->toArray();
            $user->syncRoles($roleNames);
            // 地區權限
            if ($request->areas) {
                foreach ($request->areas as $area_no) {
                    $user->areas()->create(['area_no' => $area_no]);
                }
            }

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '新增失敗：' . $e->getMessage(),
            ], 500);
        }
    }

    // 編輯
    public function edit($id)
    {
        $data = $this->getFormData();
        $data['data'] = DB::table('t8_person as a')
            ->leftJoin('t8_person as b', 'b.person_id', '=', 'a.updated_by')
            ->leftJoin('t8_person as c', 'c.person_id', '=', 'a.created_by')
            ->select('a.*', 'c.person_name as created_by', 'b.person_name as updated_by')
            ->where('a.person_id', $id)
            ->first();
        if ($data['data']) {
            $data['data']->created_by = $data['data']->created_by ?: '管理員';
        }

        $user = User::where('account_id', $id)->firstOrFail();
        $data['user'] = $user;
        $data['depart'] = DB::table('t8_department')->pluck('dept_name', 'dept_id')->toArray();
        $data['post'] = DB::table('t8_post')->pluck('post_name', 'post_id')->toArray();
        $data['userRoles'] = $user->getRoleNames()->toArray();
        $data['userAreas'] = DB::table('users_area')->where('account_id', $id)->pluck('area_no')->toArray();
        // $data['induction_date'] = $data['data']->induction_date ? date('Y-m-d', strtotime($data['data']->induction_date)) : '';
        // $data['dimission_date'] = $data['data']->dimission_date ? date('Y-m-d', strtotime($data['data']->dimission_date)) : '';
        $data['isEdit'] = true;
        $data['account_id'] = $id;
        $data['name'] = $data['data']->person_name ?? $user->name;
        $data['created_by'] = $data['data']->created_by ?? '';
        $data['created_at'] = $data['data']->created_at ?? '';
        $data['updated_by'] = $data['data']->updated_by ?? '';
        $data['updated_at'] = $data['data']->updated_at ?? '';

        // ddd($data['data']->induction_date);
        return view('pages.admin.users.users-edit', $data);
    }

    // 更新
    public function update(Request $request, $id)
    {
        try {
            // ddd($request->all());
            $user = User::where('account_id', $id)->firstOrFail();
            // 角色權限
            if ($request->has('roles')) {
                $roleNames = Role::whereIn('id', $request->roles)->pluck('name')->toArray();
                $user->syncRoles($roleNames);
            } else {
                $user->syncRoles([]); // 如果沒有選擇角色，移除所有角色
            }

            // 地區權限
            $currentAreas = $user->areas()->pluck('area_no')->sort()->values()->toArray();
            $newAreas = collect($request->areas)->sort()->values()->toArray();
            if ($currentAreas !== $newAreas) {
                $user->areas()->delete();
                foreach ($newAreas as $area_no) {
                    $user->areas()->create(['area_no' => $area_no]);
                }
            }
            $user->name = $request->input('name');
            $user->area_no = $request->filled('area_no') ? $request->input('area_no') : null;
            $user->leader_id = $request->has('leader_id') ? $request->input('leader_id') : null;
            $user->is_sales = $request->has('is_sales') ? 1 : 0;
            $user->is_warehouse = $request->has('is_warehouse') ? 1 : 0;
            $user->is_surveyor = $request->has('is_surveyor') ? 1 : 0;
            $user->is_maintenance = $request->has('is_maintenance') ? 1 : 0;

            if ($request->filled('password')) {
                $user->password = bcrypt($request->password);
            }
            
            $name = $request->input('name');
            $email = $request->input('email');
            $dept_id = $request->input('dept_id');
            $post_id = $request->input('post_id');
            $induction_date = $request->input('induction_date');
            $birthday = $request->input('birthday');
            $sex = $request->input('sex');
            $phone = $request->input('phone');
            $married_status = $request->input('married_status');
            $dimission_date = $request->filled('dimission_date') ? $request->input('dimission_date') : null;
            T8Person::where('person_id', $id)
            ->update([
                'person_name' => $name,
                'dept_id' => $dept_id,
                'post_id' => $post_id,
                'induction_date' => $induction_date,
                'birthday' => $birthday,
                'sex' => $sex,
                'phone' => $phone,
                'email' => $email,
                'married_status' => $married_status,
                'dimission_date' => $dimission_date
                ]);
            // 設定最後更新人
            $user->updated_by = Auth::user()->id;
            $user->save();

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '更新失敗：' . $e->getMessage(),
            ], 500);
        }
    }

    // 取得選單資料
    private function getFormData()
    {
        $users = User::active()->select(['id', 'account_id', 'name'])->get();
        $roles = Role::get();
        $areas = Area::toArray();

        return compact('roles', 'areas', 'users');
    }

    // 讓目前登入者模擬指定帳號
    public function impersonate($id)
    {
        // 如果已在模擬狀態，先自動停止模擬
        if (Session::has('ImpersonatedUser')) {
            Auth::user()->leaveImpersonation();
            Session::forget('ImpersonatedUser');
            Cache::forget('menus_for_' . Auth::id());
        }
        $user = User::with(['person.post', 'person.department'])->where('account_id', $id)->firstOrFail();
        Auth::user()->impersonate($user);
        Session::put('ImpersonatedUser', [
            'name' => $user->name,
            'account_id' => $user->account_id,
            'dept_name' => $user->person->department->dept_name ?? '外部員工',
            'post_name' => $user->person->post->post_name ?? '外部員工',
            'email' => $user->person->email ?? '無email',
            'sex' => $user->person->sex ?? 1,
        ]);
        if (! request()->ajax()) {
            return redirect('/dashboard');
        }
    }

    // 停止模擬
    public function stopImpersonate()
    {
        Auth::user()->leaveImpersonation();
        Session::forget('ImpersonatedUser');
        Cache::forget('menus_for_' . Auth::id());
        $referer = request()->headers->get('referer');
        if ($referer && preg_match('#/request/\w+#', parse_url($referer, PHP_URL_PATH))) {
            // 如果是 /request/xxx 頁面，重整原頁面
            return redirect($referer);
        }

        if (Auth::user()->can('menu.1002.view')) {
            return redirect('/admin/users');
        }

        return redirect('/dashboard');
    }

    public function storeUser(Request $request)
    {
        $request = $request->all();
        $password = $request['password'] ?? preg_replace('/[.\-]/', '', explode('@', $request['email'])[0] ?? '');
        $is_it = User::where('account_id', $request['account_id'])->first();
        if($is_it){
            return response()->json([
                'success' => false,
                'message' => '新增失敗： '. $request['account_id'] .' 帳號已存在',
            ], 400);
        }
        DB::beginTransaction();
        try {
            $user = User::create([
                'account_id' => $request['account_id'],
                'name' => $request['name'],
                'email' => $request['email'],
                'password' => bcrypt($password),
                'created_by' => Auth::user()->account_id,
                'updated_by' => Auth::user()->id,
                'is_sales' => 0,
                'is_warehouse' => 0,
                'is_surveyor' => 0,
                'is_maintenance' => 0,
            ]);
            // ddd($request['married_status']);

            $person = T8Person::create([
                'person_id' => $request['account_id'],
                'person_name' => $request['name'],
                'dept_id' => $request['dept_id'],
                'post_id' => $request['post_id'],
                'sex' => $request['sex'],
                'induction_date' => $request['induction_date'],
                'birthday' => $request['birthday'],
                'married_status' => $request['married_status'],
                'phone' => $request['phone'],
                'email' => $request['email'],
                'is_active' => 1,
                'created_by' => Auth::user()->account_id,
                'updated_by' => Auth::user()->account_id,
            ]);

            DB::commit();

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            ddd($e->getMessage());

            return response()->json([
                'success' => false,
                'message' => '新增失敗：' . $e->getMessage(),
            ], 500);
        }
    }

    public function destroy($id)
    {
        T8Person::where('person_id', $id)->firstOrFail()->delete();
        User::where('account_id', $id)->firstOrFail()->delete();
        
        return response()->json(['success' => true]);
    }
}
