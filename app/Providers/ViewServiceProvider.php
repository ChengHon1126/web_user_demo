<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Request;
use Spatie\Permission\Models\Permission;
use App\Models\Menu;
use App\Models\MenuSub;
use App\Models\User;

/**
 * ViewServiceProvider
 *
 * 這個 Provider 用來註冊與「視圖（View）」相關的全域設定。
 * 常見用途：
 * - 註冊 View Composer（自動將資料注入到指定的 view）
 * - 註冊全域 view 變數
 *
 * 範例：
 * - 將動態產生的選單資料（menu）自動注入到 layouts.app 視圖
 */
class ViewServiceProvider extends ServiceProvider
{
    public function boot()
    {
        //View::composer('layouts.app', function ($view) {
        View::composer(['layouts.app', 'partials.*'/* , 'components.*' */], function ($view) {

            $user = Auth::user();
            
            if (!$user) {
                View::share([
                    'menuItems' => [],
                    'maintainerData' => null
                ]);
                return;
            }

            // 取得當前路徑
            $currentPath = Request::path();
            // 找出對應的 menu_sub
            $currentMenuSub = $this->getCurrentMenuSub($currentPath);
            
            // 取得 maintainer_id 資料            
            static $maintainerCache = [];
            $maintainerData = null;
            if ($currentMenuSub && $currentMenuSub->maintainer_id) {
                if (!isset($maintainerCache[$currentMenuSub->maintainer_id])) {
                    $maintainerCache[$currentMenuSub->maintainer_id] = User::where('account_id', $currentMenuSub->maintainer_id)->first();
                }
                $maintainer = $maintainerCache[$currentMenuSub->maintainer_id];
                $maintainerData = [
                    'maintainer_id' => $currentMenuSub->maintainer_id,
                    'maintainer_name' => $maintainer ? $maintainer->name : '未知',
                ];
            }
            //ddd($maintainerData);
            if(Auth::user()->isImpersonated()){
                // 這裡可以加上權限過濾
                if ($user->hasRole('超級管理員')) {
                     $menus =  Menu::with(['menuSubs' => function($q) {
                        $q->orderBy('sub_seq');
                    }])->orderBy('menu_seq')->get();
                }else{                    
                    // 取得該使用者有 view 權限的 menu_sub_id
                    $allowedSubIds = $user->getAllPermissions()
                                        ->where('action', 'view')
                                        ->pluck('menu_sub_id')
                                        ->toArray();
                    // 只撈有權限的子選單
                     $menus =  Menu::with(['menuSubs' => function($q) use ($allowedSubIds) {
                            $q->whereIn('id', $allowedSubIds)->orderBy('sub_seq');
                        }])
                        ->whereHas('menuSubs', function($q) use ($allowedSubIds) {
                            $q->whereIn('id', $allowedSubIds);
                        })
                        ->orderBy('menu_seq')
                        ->get();
                }
            }else{
                // 用快取讀取選單(600秒=10分鐘)
                $menus = Cache::remember('menus_for_' . $user->id, 600, function() use ($user) {
                    // 這裡可以加上權限過濾
                    if ($user->hasRole('超級管理員')) {
                        return Menu::with(['menuSubs' => function($q) {
                            $q->orderBy('sub_seq');
                        }])->orderBy('menu_seq')->get();
                    }else{                    
                        // 取得該使用者有 view 權限的 menu_sub_id
                        $allowedSubIds = $user->getAllPermissions()
                                            ->where('action', 'view')
                                            ->pluck('menu_sub_id')
                                            ->toArray();
                        // 只撈有權限的子選單
                        return Menu::with(['menuSubs' => function($q) use ($allowedSubIds) {
                                $q->whereIn('id', $allowedSubIds)->orderBy('sub_seq');
                            }])
                            ->whereHas('menuSubs', function($q) use ($allowedSubIds) {
                                $q->whereIn('id', $allowedSubIds);
                            })
                            ->orderBy('menu_seq')
                            ->get();
                    }
                });
            }

            $menuItems = [];
            foreach ($menus as $parent) {
                $items = [];
                foreach ($parent->menuSubs as $sub) {
                    $items[] = [
                        'label' => $sub->sub_name,
                        'url' => '/' . trim($parent->menu_path, '/') . '/' . ltrim($sub->sub_path ?? '', '/'),
                        'is_external' => $sub->is_external,
                    ];
                }

                $menuItems[] = [
                    'title' => $parent->menu_name,
                    'items' => $items,
                ];
            }
            //ddd($maintainerData);
            //ddd($currentMenuSub);
            
            //$view->with([
            View::share([
                'menuItems' => $menuItems,
                'maintainerData' => $maintainerData
            ]);
            //$view->with('menuItems', $menuItems);
        });
    }

    private function getCurrentMenuSub($currentPath)
    {
        static $cache = [];
        if (isset($cache[$currentPath])) {
            return $cache[$currentPath];
        }
        $pathSegments = explode('/', trim($currentPath, '/'));
        if (count($pathSegments) >= 2) {
            $menuPath = $pathSegments[0];
            $subPath = $pathSegments[1];
            $result = MenuSub::whereHas('menu', function($query) use ($menuPath) {
                    $query->where('menu_path', $menuPath);
                })
                ->where('sub_path', $subPath)
                ->first();
            $cache[$currentPath] = $result;
            return $result;
        }
        return null;
    }
    /* private function getCurrentMenuSub($currentPath)
    {
        // 將路徑分解
        $pathSegments = explode('/', trim($currentPath, '/'));
        
        if (count($pathSegments) >= 2) {
            $menuPath = $pathSegments[0];
            $subPath = $pathSegments[1];
            
            // 查找對應的 menu_sub
            return MenuSub::whereHas('menu', function($query) use ($menuPath) {
                $query->where('menu_path', $menuPath);
            })
            ->where('sub_path', $subPath)
            ->first();
        }
        
        return null;
    } */
}