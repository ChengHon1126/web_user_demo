<?php

namespace App\Providers;

use App\Actions\Jetstream\DeleteUser;
use Illuminate\Support\ServiceProvider;
use Laravel\Jetstream\Jetstream;

/**
 * JetstreamServiceProvider
 *
 * 這個 Provider 用來註冊與 Laravel Jetstream（帳號管理、API 權杖、團隊等）相關的設定。
 * 常見用途：
 * - 註冊自訂的帳號刪除行為
 * - 設定 API 權杖的預設權限與可用權限
 */
class JetstreamServiceProvider extends ServiceProvider
{
    /**
     * 註冊 Jetstream 相關服務
     */
    public function register(): void
    {
        //
    }

    /**
     * 啟動 Jetstream 相關設定
     */
    public function boot(): void
    {
        $this->configurePermissions();

        // 註冊自訂的帳號刪除行為
        Jetstream::deleteUsersUsing(DeleteUser::class);
    }

    /**
     * 設定 API 權杖的預設權限與可用權限
     */
    protected function configurePermissions(): void
    {
        // 預設 API 權杖權限
        Jetstream::defaultApiTokenPermissions(['read']);

        // 可用的 API 權杖權限
        Jetstream::permissions([
            'create',
            'read',
            'update',
            'delete',
        ]);
    }
}
