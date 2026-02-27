<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;

/**
 * AuthServiceProvider
 *
 * 這個 Provider 用來註冊與授權（權限）相關的設定。
 * 常見用途：
 * - 註冊 Gate（權限規則）
 * - 註冊 Policy（模型授權）
 * - 設定全域授權邏輯
 *
 * 範例：
 * - 讓「超級管理員」自動擁有所有權限（Gate::before）
 */
class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // 超級管理員擁有所有權限(跳過所有權限驗證)
        /*
        * auth()->user()->can('wipwhole.first')=>true
        */
        Gate::before(function ($user, $ability) {
            return $user->hasRole('超級管理員') ? true : null;
        });
    }
}
