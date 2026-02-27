<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        // 清除快取或重置
        $this->command->info('開始同步選單...');
        
        // 定義選單結構
        $menus = $this->getMenuStructure();
        
        // 建立選單
        $this->createMenus($menus);
        
        $this->command->info('選單同步完成！');
    }
}
