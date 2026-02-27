<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use App\Models\Menu;
use App\Models\MenuSub;
use Exception;

class SyncPermissions extends Command
{
    //sail artisan app:sync-permissions
    //php artisan app:sync-permissions
    protected $signature = 'app:sync-permissions';
    protected $description = '同步權限到資料庫';

    public function handle()
    {
        $startTime = microtime(true);
        $this->info('▶ 開始同步權限...');

        try {
            // 重置權限快取
            app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
            // 從選單自動生成權限
            $this->syncMenuPermissions();
            // 同步功能權限
            $this->syncFunctionalPermissions();
            $this->info("✅ 權限同步完成！執行時間：" . round(microtime(true) - $startTime, 2) . " 秒");
            // 顯示統計資訊
            $this->showStatistics();
            return Command::SUCCESS;
        } catch (Exception $e) {
            $this->error("同步過程中發生錯誤：{$e->getMessage()}");
            return Command::FAILURE;
        }
    }

    //從選單自動生成權限
    private function syncMenuPermissions()
    {
        $this->info('➊ 同步選單權限');

        $permissionsData = [];
        $currentPermissionNames = [];

        // 取得所有選單和子選單
        $menus = Menu::with('menuSubs')->get();

        foreach ($menus as $menu) {
            foreach ($menu->menuSubs as $menuSub) {
                $actions = ['view', 'create', 'edit', 'delete', 'all_area'];
                foreach ($actions as $action) {
                    // 使用 menu_sub 的 id 來建立權限名稱
                    $permissionName = "menu.{$menuSub->id}.{$action}";
                    $currentPermissionNames[] = $permissionName;

                    $permissionsData[] = [
                        'name' => $permissionName,
                        'guard_name' => 'web',
                        'description' => "{$menu->menu_name} - {$menuSub->sub_name} - " . ucfirst($action),
                        'type' => 1,
                        'menu_sub_id' => $menuSub->id,
                        'action' => $action,
                        'created_at' => now(),
                        'updated_at' => now()
                    ];
                }
            }
        }

        if (!empty($permissionsData)) {
            // 檢查哪些是新權限
            $existingPermissions = Permission::where('type', 1)
                ->whereIn('name', $currentPermissionNames)
                ->pluck('name')
                ->toArray();

            $newPermissions = array_diff($currentPermissionNames, $existingPermissions);

            if (!empty($newPermissions)) {
                $this->info("➕ 新增的選單權限 (" . count($newPermissions) . " 個):");
                foreach ($newPermissions as $permission) {
                    $this->line("  + {$permission}");
                }
            } else {
                $this->info("✓ 沒有新的選單權限需要新增");
            }

            Permission::upsert(
                $permissionsData,
                ['name', 'guard_name'],
                ['description', 'menu_sub_id', 'action', 'updated_at']
            );

            $this->info("✓ 批量同步 " . count($permissionsData) . " 個選單權限");
        }

        $this->cleanMenuPermissions($currentPermissionNames);
    }

    //同步功能權限
    private function syncFunctionalPermissions()
    {
        $this->info('➋ 同步功能權限');
        $functionalPermissions=[];
        // $functionalPermissions = [
        //     'wipwhole.first' => '大日程變更-初審',
        //     'wipwhole.access' => '大日程變更-通過',
        //     'wipwhole.p1' => '大日程-工務',
        //     'wipwhole.p2' => '大日程-營業',
        //     'wipwhole.z2' => '大日程-營業主管',
        //     'wipwhole.p3' => '大日程-設計',
        //     'wipwhole.z3' => '大日程-設計主管',
        //     'wipwhole.p4' => '大日程-業務',
        //     'wipwhole.p5' => '大日程-生管',
        //     'wipwhole.p6' => '大日程-品証',
        //     'wipwhole.z6' => '大日程-品証主管',
        //     'wipwhole.p7' => '大日程-工務助理',
        //     'wipwhole.z7' => '大日程-工務助理組長',
        //     'wipwhole.s1' => '大日程-移交日修改權限',
        //     'wipwhole.s2' => '大日程-免保數修改權限',
        // ];

        $permissionsData = [];
        $currentFunctionalNames = array_keys($functionalPermissions);

        foreach ($functionalPermissions as $name => $description) {
            $permissionsData[] = [
                'name' => $name,
                'guard_name' => 'web',
                'description' => $description,
                'type' => 2,
                'menu_sub_id' => null,
                'action' => null,
                'created_at' => now(),
                'updated_at' => now()
            ];
        }

        if (!empty($permissionsData)) {
            // 檢查哪些是新的功能權限
            $existingFunctionalPermissions = Permission::where('type', 2)
                ->whereIn('name', $currentFunctionalNames)
                ->pluck('name')
                ->toArray();

            $newFunctionalPermissions = array_diff($currentFunctionalNames, $existingFunctionalPermissions);

            if (!empty($newFunctionalPermissions)) {
                $this->warn("➕ 新增的功能權限 (" . count($newFunctionalPermissions) . " 個):");
                foreach ($newFunctionalPermissions as $permission) {
                    $description = $functionalPermissions[$permission];
                    $this->line("  + {$permission} ({$description})");
                }
            } else {
                $this->info("✓ 沒有新的功能權限需要新增");
            }

            // 批量 upsert 功能權限
            Permission::upsert(
                $permissionsData,
                ['name', 'guard_name'], // 唯一鍵
                ['description', 'updated_at'] // 要更新的欄位
            );

            $this->info("✓ 批量同步 " . count($permissionsData) . " 個功能權限");
        }

        // 清理過期的功能權限
        $this->cleanFunctionalPermissions($currentFunctionalNames);
    }

    //清理選單權限（移除不存在的選單權限）
    private function cleanMenuPermissions($currentPermissionNames)
    {
        $this->info('🧹 清理過期的選單權限...');

        // 找出資料庫中 type = 1 但不在目前權限清單中的權限
        // 同時檢查 menu_sub_id 是否還存在
        $orphanedPermissions = Permission::where('type', 1)
            ->where(function ($query) use ($currentPermissionNames) {
                $query->whereNotIn('name', $currentPermissionNames)
                    ->orWhere(function ($subQuery) {
                        $subQuery->whereNotNull('menu_sub_id')
                            ->whereNotExists(function ($existsQuery) {
                                $existsQuery->select('id')
                                    ->from('menu_sub')
                                    ->whereColumn('menu_sub.id', 'permissions.menu_sub_id');
                            });
                    });
            })
            ->get();

        if ($orphanedPermissions->count() > 0) {
            $this->warn("❌ 發現過期的選單權限 ({$orphanedPermissions->count()} 個):");

            foreach ($orphanedPermissions as $permission) {
                $roleCount = $permission->roles()->count();
                $userCount = $permission->users()->count();

                $usage = [];
                if ($roleCount > 0) $usage[] = "{$roleCount} 個角色";
                if ($userCount > 0) $usage[] = "{$userCount} 個用戶";

                $usageText = !empty($usage) ? " [被 " . implode(', ', $usage) . " 使用]" : "";

                // 判斷過期原因
                $reason = "";
                if ($permission->menu_sub_id) {
                    $menuSub = \App\Models\MenuSub::find($permission->menu_sub_id);
                    if (!$menuSub) {
                        $reason = " [子選單已刪除]";
                    }
                }

                $this->line("  - {$permission->name}{$reason}{$usageText}");
            }

            // 自動刪除（您已經註解掉確認對話框）
            $affectedRoles = [];
            $affectedUsers = [];

            foreach ($orphanedPermissions as $permission) {
                $roles = $permission->roles()->pluck('name')->toArray();
                $users = $permission->users()->pluck('name')->toArray();

                $affectedRoles = array_merge($affectedRoles, $roles);
                $affectedUsers = array_merge($affectedUsers, $users);

                // 移除關聯
                $permission->roles()->detach();
                $permission->users()->detach();
            }

            // 刪除權限
            foreach ($orphanedPermissions as $permission) {
                $permission->delete();
            }

            $affectedRoles = array_unique($affectedRoles);
            $affectedUsers = array_unique($affectedUsers);

            $this->info("✅ 已刪除 {$orphanedPermissions->count()} 個過期選單權限");

            if (!empty($affectedRoles)) {
                $this->warn("  影響的角色: " . implode(', ', $affectedRoles));
            }
            if (!empty($affectedUsers)) {
                $this->warn("  影響的用戶: " . implode(', ', $affectedUsers));
            }
        } else {
            $this->info("✓ 沒有發現過期的選單權限");
        }
    }

    //清理功能權限
    private function cleanFunctionalPermissions($currentFunctionalNames)
    {
        $this->info('清理過期的功能權限...');

        // 找出資料庫中 type = 2 但不在目前權限清單中的權限
        $orphanedFunctionalPermissions = Permission::where('type', 2)
            ->whereNotIn('name', $currentFunctionalNames)
            ->get();

        if ($orphanedFunctionalPermissions->count() > 0) {
            $this->warn("❌ 刪除過期的功能權限 ({$orphanedFunctionalPermissions->count()} 個):");

            foreach ($orphanedFunctionalPermissions as $permission) {
                // 檢查是否有角色或用戶使用此權限
                $roleCount = $permission->roles()->count();
                $userCount = $permission->users()->count();

                $usage = [];
                if ($roleCount > 0) $usage[] = "{$roleCount} 個角色";
                if ($userCount > 0) $usage[] = "{$userCount} 個用戶";

                $usageText = !empty($usage) ? " [被 " . implode(', ', $usage) . " 使用]" : "";
                $description = $permission->description ? " ({$permission->description})" : "";
                $this->line("  - {$permission->name}{$description}{$usageText}");
            }

            //if ($this->confirm('是否要刪除這些過期的功能權限？', false)) {
            // 移除關聯並刪除
            foreach ($orphanedFunctionalPermissions as $permission) {
                $permission->roles()->detach();
                $permission->users()->detach();
            }

            Permission::where('type', 2)
                ->whereNotIn('name', $currentFunctionalNames)
                ->delete();

            $this->error("✅ 已刪除 {$orphanedFunctionalPermissions->count()} 個過期功能權限");
            /* } else {
                $this->info(" ✓ 保留所有過期的功能權限");
            } */
        } else {
            $this->info("✓ 沒有發現過期的功能權限");
        }
    }

    //顯示統計資訊
    private function showStatistics()
    {
        $this->info('');
        $this->info('📊 權限統計資訊');

        $permissionCount = Permission::count();
        $roleCount = Role::count();

        $menuPermissionCount = Permission::where('type', 1)->count();
        $functionalPermissionCount = Permission::where('type', 2)->count();

        $this->table(['項目', '數量'], [
            ['選單權限', $menuPermissionCount],
            ['功能權限', $functionalPermissionCount],
            ['權限總數', $permissionCount],
            ['角色總數', $roleCount]
        ]);
    }
}
