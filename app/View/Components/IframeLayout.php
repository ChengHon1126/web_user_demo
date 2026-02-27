<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * AppLayout 元件
 *
 * 用來渲染登入後的畫面佈局（layouts.app）。
 * 可在 Blade 中以 <x-iframe-layout :title="$title??''"> 使用，統一管理登入後的畫面結構。
 */
class IframeLayout extends Component
{
    public $title;
    public $bg;

    public function __construct($title = null, $bg = null) {
        $this->title = $title ?: config('app.name', 'Masada內部管理系統');
        $this->bg = $bg ?: '';
    }

    public function render(): View {
        return view('layouts.iframe');
    }
}
