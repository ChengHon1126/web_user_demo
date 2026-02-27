<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\DelegatesController;
use App\Http\Controllers\Admin\DeptController;
use App\Http\Controllers\Admin\MeetingController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\RolesController;
use App\Http\Controllers\Admin\UsersController;
use App\Http\Controllers\Auth\JwtLoginController;
use App\Http\Controllers\CommonController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FileDownloadController;
use App\Http\Controllers\FileUploadController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\TestController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/qqq', [TestController::class, 'old_test']);

// 首頁判斷是否登入
Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }

    return view('auth.login');
});

// JWT登入
Route::get('/jwt-login/{token}', [JwtLoginController::class, 'loginByJwt']);
// 上傳檔案
Route::post('/upload-temp', [FileUploadController::class, 'uploadTemp']);
 // 編輯Table顯示欄位
Route::get('/visibility', [CommonController::class, 'visibility']);
// 下載檔案
Route::get('/files/{hash}', [FileDownloadController::class, 'download'])->name('files.download');
// 已登入頁面
Route::middleware([
    'auth', // 驗證使用者是否登入
    config('jetstream.auth_session'), // Jetstream 的 session 驗證
])->group(function () {
    // 語系切換
    Route::get('/locale/{locale}', [LocaleController::class, 'change'])->name('locale.change')->where('locale', 'zh_TW|vi|id');
    // 顯示頁面說明圖
    Route::get('/manual/{pages}', function ($pages) {
        // 支援多張圖：用逗號分隔
        $pageList = explode(',', $pages);
        $images = array_map(fn($page) => "manual/{$page}.png", $pageList);

        return view('components.manual', ['images' => $images]);
    })->name('manual.page');
    // 強制閱讀公告
    Route::get('/announcement/force-read/{announcement}', [AnnouncementController::class, 'forceRead'])->name('announcement.force-read');
    Route::post('/announcement/mark-read/{announcement}', [AnnouncementController::class, 'markAsRead'])->name('announcement.mark-read');
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/sign', [DashboardController::class, 'sign']);
    Route::get('/dashboard/done', [DashboardController::class, 'done']);
    Route::get('/dashboard/approval', [DashboardController::class, 'approval']);
    Route::get('/dashboard/board', [DashboardController::class, 'board']);
    Route::get('/dashboard/board/{id}', [DashboardController::class, 'boardDetail']);
    Route::get('/dashboard/notice', [DashboardController::class, 'notice']);
    Route::delete('/dashboard/notice/{id}', [DashboardController::class, 'removeNotice']);
    Route::post('/dashboard/star', [DashboardController::class, 'updateStar']);
    Route::resource('meeting', MeetingController::class, ['except' => ['show']]);
    Route::get('/meeting/data', [MeetingController::class, 'data']);
    /* 行政管理******************************************************************************************* */
    // 選單管理
    Route::resource('admin/menu', MenuController::class, ['except' => ['show']]);
    Route::get('/admin/menu/data', [MenuController::class, 'data']);
    Route::get('/admin/menu/{id}/role', [MenuController::class, 'editRole']);
    Route::put('/admin/menu/{id}/role', [MenuController::class, 'updateRole']);
    // 帳號管理
    Route::resource('admin/users', UsersController::class, ['except' => ['show', 'create']]);
    Route::get('/admin/users/create/user', [UsersController::class, 'createUser']);
    Route::post('/admin/users/create/user', [UsersController::class, 'storeUser']);
    Route::get('/admin/users/create/{id}', [UsersController::class, 'create']);
    Route::get('/admin/users/data', [UsersController::class, 'data']);
    Route::post('/admin/users/{id}/impersonate', [UsersController::class, 'impersonate'])->name('admin.users.impersonate');
    Route::get('/admin/users/{id}/impersonate', [UsersController::class, 'impersonate']);
    Route::get('/admin/users/stop-impersonate', [UsersController::class, 'stopImpersonate'])->name('admin.users.stopImpersonate');
    // 職務代理管理
    Route::resource('/admin/delegates', DelegatesController::class, ['except' => ['show']]);
    Route::get('/admin/delegates/data', [DelegatesController::class, 'data']);
    // 角色管理
    Route::resource('admin/roles', RolesController::class, ['except' => ['show']]);
    Route::get('/admin/roles/data', [RolesController::class, 'data']);
    Route::get('/admin/roles/{role}/permissions', [RolesController::class, 'editPermissions']);
    Route::put('/admin/roles/{role}/permissions', [RolesController::class, 'updatePermissions']);
    // 部門管理
    Route::resource('admin/dept', DeptController::class, ['except' => ['show']]);
    Route::get('/admin/dept/data', [DeptController::class, 'data']);

});

Route::get('/files/preview/{hash}', [FileDownloadController::class, 'previews'])
    ->name('files.preview')
    ->middleware('signed');

/*** Route::resource *************************
    index	GET         /admin/menu
    create	GET         /admin/menu/create
    store	POST        /admin/menu
    show	GET         /admin/menu/{id}
    edit	GET         /admin/menu/{id}/edit
    update	PUT         /admin/menu/{id}
    destroy	DELETE      /admin/menu/{id}
 **********************************************/
