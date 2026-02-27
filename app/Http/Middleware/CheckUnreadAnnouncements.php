<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Announcement;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Session;

class CheckUnreadAnnouncements
{
    public function handle(Request $request, Closure $next): Response
    {
        // 排除以下請求:
        // 1. 登入相關頁面
        // 2. 公告相關路由 (避免無限迴圈)
        // 3. API 請求
        // 4. AJAX 請求 (表單提交、Tabulator 資料載入等)
        // 5. POST/PUT/DELETE 請求 (避免干擾資料提交)
        if ($request->routeIs('login', 'logout', 'announcement.*') 
            || $request->is('api/*')
            || $request->is('files/*')
            || $request->is('*/data')
            || $request->ajax()
            || $request->wantsJson()
            || !$request->isMethod('GET')
            || $request->input('Gml')  // ✅ GlobalModal 載入的表單
            || $request->header('X-Requested-With') === 'XMLHttpRequest' // ✅ AJAX 請求
            || Session::has('ImpersonatedUser')) { // ✅ 檢查模擬狀態
            return $next($request);
        }

        $user = auth()->user();
        
        if ($user) {
            // 檢查是否有未讀的強制閱讀公告
            // $unreadAnnouncement = Announcement::query()
            //     // 未確認閱讀
            //     ->whereDoesntHave('reads', function($query) use ($user) {
            //         $query->where('user_id', $user->id)
            //               ->whereNotNull('acknowledged_at');
            //     })
            //     ->where('is_forced_read', 1)
            //     ->where('status', 1) // 已發布
            //     // ✅ 已核准(3) 或 無需簽核(NULL)
            //     ->where(function($query) {
            //         $query->where('approval_status', 3)
            //               ->orWhereNull('approval_status');
            //     })
            //     //->where('approval_status', 3)
            //     ->where(function($query) {
            //         $query->whereNull('start_at')
            //               ->orWhere('start_at', '<=', now());
            //     })
            //     ->where(function($query) {
            //         $query->whereNull('end_at')
            //               ->orWhere('end_at', '>=', now());
            //     })
            //     // ✅ 檢查發布對象
            //     ->where(function($query) use ($user) {
            //         // 全體員工
            //         $query->whereHas('targets', function($q) {
            //             $q->where('target_type', 'all')
            //               ->where('is_excluded', false);
            //         })
            //         // 或指定角色
            //         ->orWhereHas('targets', function($q) use ($user) {
            //             $q->where('target_type', 'role')
            //               ->where('is_excluded', false)
            //               ->whereIn('target_id', $user->roles->pluck('id'));
            //         })
            //         // 或指定部門
            //         ->orWhereHas('targets', function($q) use ($user) {
            //             $q->where('target_type', 'department')
            //               ->where('is_excluded', false)
            //               ->where('target_id', $user->dept_id);
            //         });
            //     })
            //     // ✅ 排除被排除的對象
            //     ->whereDoesntHave('targets', function($query) use ($user) {
            //         // 排除的角色
            //         $query->where('target_type', 'role')
            //               ->where('is_excluded', true)
            //               ->whereIn('target_id', $user->roles->pluck('id'));
            //     })
            //     ->whereDoesntHave('targets', function($query) use ($user) {
            //         // 排除的部門
            //         $query->where('target_type', 'department')
            //               ->where('is_excluded', true)
            //               ->where('target_id', $user->dept_id);
            //     })
            //     ->orderBy('is_pinned', 'desc')
            //     ->orderBy('created_at', 'asc')
            //     ->first();

            // if ($unreadAnnouncement) {
            //     // 儲存使用者原本要前往的頁面
            //     session(['intended_url' => $request->fullUrl()]);
                
            //     // 重導向到強制閱讀頁面
            //     return redirect()->route('announcement.force-read', $unreadAnnouncement->id);
            // }
        }

        return $next($request);
    }
}