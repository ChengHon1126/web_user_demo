<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Mail;
use Illuminate\Mail\Events\MessageSending;

/**
 * AppServiceProvider
 *
 * 這個 Provider 用來註冊全域服務或全域啟動邏輯。
 * 建議將「整個專案都會用到」的註冊程式碼寫在這裡。
 * 
 * 常見用途：
 * - 綁定全域服務到 Service Container
 * - 註冊全域 macro、helper
 * - 全域 facade 註冊
 * - 其他全域初始化設定
 * 
 */
class AppServiceProvider extends ServiceProvider
{
    //註冊全域服務（Service Container 綁定等）
    public function register(): void
    {
        
    }

    //啟動全域設定（如 macro、全域初始化等）
    public function boot(): void
    {
        if (Session::has('locale')) {
            app()->setLocale(Session::get('locale'));
        }

        //測試環境只會寄給指定收件者
        if ($addr = config('mail.to.address')) {
            Mail::alwaysTo($addr, config('mail.to.name'));
        }
    }
}
