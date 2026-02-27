<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * GuestLayout 元件
 *
 * 用來渲染訪客（未登入）畫面佈局（layouts.guest）。
 * 可在 Blade 中以 <x-guest-layout> 使用，統一管理訪客畫面結構。
 */
class GuestLayout extends Component
{
    public function render(): View
    {
        return view('layouts.guest');
    }
}
