<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Menu;
use App\Models\MenuSub;
use Exception;

class SyncMenu extends Command
{
    //sail artisan app:sync-menu
    //php artisan app:sync-menu
    protected $signature = 'app:sync-menu';
    protected $description = '同步選單到資料庫';

    public function handle()
    {
        $startTime = microtime(true);
        $this->info('開始同步選單...');

        try {
            //1. 取得選單結構定義
            $mainMenus = $this->getMenuStructure();
            $subMenus = $this->getMenuSubStructure();

            //2. 同步主選單
            $this->syncMainMenus($mainMenus);

            //3. 同步子選單
            $this->syncSubMenus($subMenus);

            //4. 清理不再使用的選單
            $this->cleanupOldMenus($mainMenus, $subMenus);

            $this->info("✅ 選單同步完成！執行時間：" . round(microtime(true) - $startTime, 2) . " 秒");
            //5. 顯示統計
            $this->showStatistics();

            return Command::SUCCESS;
        } catch (Exception $e) {
            $this->error("同步過程中發生錯誤：{$e->getMessage()}");
            return Command::FAILURE;
        }
    }

    //主選單資料
    private function getMenuStructure()
    {
        $menus = [];
        $seq = 1;

        //可以調順序但ID不能改
        $menuDefinitions = [
            [1, '行政管理', 'admin'],
        ];

        foreach ($menuDefinitions as $definition) {
            $menus[] = [
                'menu_id' => $definition[0],
                'menu_name' => $definition[1],
                'menu_path' => $definition[2],
                'menu_seq' => $seq++
            ];
        }

        return $menus;
    }

    //子選單資料
    private function getMenuSubStructure()
    {
        $subMenus = [];

        //第一個識別碼會影響到權限 EX:menu.1001.view
        //可以換順序但識別碼要改的話那頁的Middleware也要更著修改權限
        // 行政管理 (menu_id: 1)
        $this->addSubMenus($subMenus, 1, [
            [1001, '✅選單管理', 'menu', 'M0468'],
            [1002, '✅帳號管理', 'users', 'M0468'],
            // [1007, '✅職務代理管理', 'delegates', 'M0482'],
            [1003, '✅角色管理', 'roles', 'M0468'],
            [1004, '✅部門管理', 'dept', 'M0468'],
        ]);


        return $subMenus;
    }
    private function addSubMenus(&$subMenus, $menuId, $menuItems)
    {
        $seq = 1;
        foreach ($menuItems as $item) {
            $subMenus[] = [
                'id' => $item[0],
                'menu_id' => $menuId,
                'sub_name' => $item[1],
                'sub_path' => $item[2],
                'sub_seq' => $seq++,
                'maintainer_id' => $item[3] ?? null,
                'is_external' => $item[4] ?? false
            ];
        }
    }


    //同步主選單
    private function syncMainMenus($menus)
    {
        $this->info('➊ 同步主選單...');

        // 檢查新增的主選單
        $currentMenuIds = collect($menus)->pluck('menu_id')->toArray();
        $existingMenuIds = Menu::whereIn('menu_id', $currentMenuIds)->pluck('menu_id')->toArray();
        $newMenuIds = array_diff($currentMenuIds, $existingMenuIds);

        if (!empty($newMenuIds)) {
            $this->info("🆕 新增的主選單 (" . count($newMenuIds) . " 個):");
            foreach ($newMenuIds as $menuId) {
                $menuInfo = collect($menus)->firstWhere('menu_id', $menuId);
                $this->line("  + [{$menuId}] {$menuInfo['menu_name']} ({$menuInfo['menu_path']})");
            }
        } else {
            $this->info("✓ 沒有新的主選單需要新增");
        }

        // 準備資料
        $menuData = collect($menus)->map(function ($menu) {
            return [
                'menu_id' => $menu['menu_id'],
                'menu_name' => $menu['menu_name'],
                'menu_path' => $menu['menu_path'],
                'menu_seq' => $menu['menu_seq'],
                'created_at' => now(),
                'updated_at' => now()
            ];
        })->toArray();

        // 批量 upsert 主選單
        Menu::upsert(
            $menuData,
            ['menu_id'], // 唯一鍵
            ['menu_name', 'menu_path', 'menu_seq', 'updated_at'] // 要更新的欄位
        );

        $this->info("✓ 批量同步 " . count($menuData) . " 個主選單");
    }

    //同步子選單
    private function syncSubMenus($subMenus)
    {
        $this->info('➋ 同步子選單...');

        if (empty($subMenus)) {
            $this->info("✓ 沒有子選單需要同步");
            return;
        }

        // 檢查新增的子選單
        $currentSubMenuIds = collect($subMenus)->pluck('id')->toArray();
        $existingSubMenuIds = MenuSub::whereIn('id', $currentSubMenuIds)->pluck('id')->toArray();
        $newSubMenuIds = array_diff($currentSubMenuIds, $existingSubMenuIds);

        if (!empty($newSubMenuIds)) {
            $this->info("🆕 新增的子選單 (" . count($newSubMenuIds) . " 個):");
            foreach ($newSubMenuIds as $id) {
                $subMenuInfo = collect($subMenus)->firstWhere('id', $id);
                $mainMenu = Menu::find($subMenuInfo['menu_id']);
                $mainMenuName = $mainMenu ? $mainMenu->menu_name : "未知選單";
                $externalText = $subMenuInfo['is_external'] ? " [外部連結]" : "";
                $this->line("  + [{$id}] {$mainMenuName} > {$subMenuInfo['sub_name']} ({$subMenuInfo['sub_path']}){$externalText}");
            }
        } else {
            $this->info("✓ 沒有新的子選單需要新增");
        }

        // 準備子選單資料
        $subMenuData = collect($subMenus)->map(function ($subMenu) {
            return [
                'id' => $subMenu['id'],
                'menu_id' => $subMenu['menu_id'],
                'sub_name' => $subMenu['sub_name'],
                'sub_seq' => $subMenu['sub_seq'],
                'sub_path' => $subMenu['sub_path'],
                'maintainer_id' => $subMenu['maintainer_id'] ?? null,
                'is_external' => $subMenu['is_external'] ?? false,
                'created_at' => now(),
                'updated_at' => now()
            ];
        })->toArray();
        // 批量 upsert 子選單
        MenuSub::upsert(
            $subMenuData,
            ['id'], // 複合唯一鍵
            ['menu_id', 'sub_name', 'sub_seq', 'sub_path', 'maintainer_id', 'is_external', 'updated_at'] // 要更新的欄位
        );

        $this->info("✓ 批量同步 " . count($subMenuData) . " 個子選單");
    }


    //清理舊的選單
    private function cleanupOldMenus($currentMainMenus, $currentSubMenus)
    {
        $this->info('🧹 清理過期的選單...');

        $this->cleanupOldMainMenus($currentMainMenus);
        $this->cleanupOldSubMenus($currentSubMenus);
    }

    //清理舊的主選單
    private function cleanupOldMainMenus($currentMenus)
    {
        $this->info('🗑️  檢查過期的主選單...');

        $currentMenuIds = collect($currentMenus)->pluck('menu_id')->toArray();

        // 找出資料庫中存在但不在當前定義中的主選單
        $oldMenus = Menu::whereNotIn('menu_id', $currentMenuIds)->get();

        if ($oldMenus->count() > 0) {
            $this->warn("❌ 發現過期的主選單 ({$oldMenus->count()} 個):");

            foreach ($oldMenus as $menu) {
                // 檢查是否有子選單
                $subMenuCount = MenuSub::where('menu_id', $menu->menu_id)->count();
                $subMenuText = $subMenuCount > 0 ? " [包含 {$subMenuCount} 個子選單]" : "";

                $this->line("  - [{$menu->menu_id}] {$menu->menu_name} ({$menu->menu_path}){$subMenuText}");
            }

            if ($this->confirm('是否要刪除這些過期的主選單？', true)) {
                $deletedSubMenuCount = 0;

                foreach ($oldMenus as $menu) {
                    // 計算要刪除的子選單數量
                    $subMenuCount = MenuSub::where('menu_id', $menu->menu_id)->count();
                    $deletedSubMenuCount += $subMenuCount;

                    // 刪除子選單
                    MenuSub::where('menu_id', $menu->menu_id)->delete();

                    // 刪除主選單
                    $menu->delete();
                }

                $this->info("✅ 已刪除 {$oldMenus->count()} 個過期主選單");
                if ($deletedSubMenuCount > 0) {
                    $this->info("✅ 同時刪除了 {$deletedSubMenuCount} 個相關子選單");
                }
            } else {
                $this->info("✓ 保留所有過期的主選單");
            }
        } else {
            $this->info("✓ 沒有發現過期的主選單");
        }
    }

    //清理舊的子選單
    private function cleanupOldSubMenus($currentSubMenus)
    {
        $this->info('🗑️  檢查過期的子選單...');

        $currentIds = collect($currentSubMenus)->pluck('id')->toArray();

        // 找出資料庫中存在但不在當前定義中的子選單
        $oldSubMenus = MenuSub::whereNotIn('id', $currentIds)->get();

        if ($oldSubMenus->count() > 0) {
            $this->warn("❌ 發現過期的子選單 ({$oldSubMenus->count()} 個):");
            foreach ($oldSubMenus as $subMenu) {
                $mainMenu = Menu::find($subMenu->menu_id);
                $mainMenuName = $mainMenu ? $mainMenu->menu_name : "已刪除的選單";
                $this->line("  - [{$subMenu->id}] {$mainMenuName} > {$subMenu->sub_name} ({$subMenu->sub_path})");
            }
            //if ($this->confirm('是否要刪除這些過期的子選單？', true)) {
            foreach ($oldSubMenus as $subMenu) {
                $subMenu->delete();
            }
            $this->info("✅ 已刪除 {$oldSubMenus->count()} 個過期子選單");
            /* } else {
                $this->info("✓ 保留所有過期的子選單");
            } */
        } else {
            $this->info("✓ 沒有發現過期的子選單");
        }
    }

    //顯示統計資訊
    private function showStatistics()
    {
        $menuCount = Menu::count();
        $subMenuCount = MenuSub::count();

        $this->table(['項目', '數量'], [
            ['主選單總數', $menuCount],
            ['子選單總數', $subMenuCount],
            ['總計', $menuCount + $subMenuCount]
        ]);
    }
}
