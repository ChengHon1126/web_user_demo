<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class LocaleController extends Controller
{
    //切換語系
    public function change($locale)
    {
        // 檢查語系是否支援
        $supportedLocales = ['zh_TW', 'vi', 'id'];
        
        if (in_array($locale, $supportedLocales)) {
            // 設定應用程式語系
            app()->setLocale($locale);
            
            // 儲存到 session
            Session::put('locale', $locale);
            
            // 如果用戶已登入，也可以儲存到用戶偏好設定
            if (auth()->check()) {
                auth()->user()->update(['locale' => $locale]);
            }
        }
        
        return redirect()->back();
    }
}