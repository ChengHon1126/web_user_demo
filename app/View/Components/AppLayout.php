<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * AppLayout 元件
 *
 * 用來渲染登入後的畫面佈局（layouts.app）。
 * 可在 Blade 中以 <x-app-layout :title="$title??''"> 使用，統一管理登入後的畫面結構。
 */
class AppLayout extends Component
{
    public $title;
    public $bg;
    public $maintainerData;

    public function __construct($title = null, $bg = null, $maintainerData = null) {
        $this->title = $title ?: config('app.name', 'Masada內部管理系統');
        $this->bg = $bg ?: '';
        $this->maintainerData = $maintainerData;
    }

    public function render(): View {
        return view('layouts.app');
    }
}
