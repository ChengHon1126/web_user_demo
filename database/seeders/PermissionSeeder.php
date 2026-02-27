<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // 定義權限
        $permissions = $this->getPermissions();

        // 建立權限
        foreach ($permissions as $name => $description) {
            Permission::firstOrCreate(
                ['name' => $name],
                ['description' => $description]
            );
        }

        // 只在開發環境或初次安裝時建立預設角色
        if (app()->environment('local') || Role::count() === 0) {
            $this->createDefaultRoles();
        }
    }

    private function getPermissions()
    {
        return [
            // 使用者管理
            'users.view' => '查看使用者',
            'users.create' => '新增使用者',
            'users.edit' => '編輯使用者',
            'users.delete' => '刪除使用者',
            'users.approve' => '帳號審核',

            // 角色管理
            'roles.view' => '查看角色',
            'roles.create' => '新增角色',
            'roles.edit' => '編輯角色',
            'roles.delete' => '刪除角色',
            'roles.permissions' => '設定角色權限',

            // 選單管理
            'menus.view' => '查看選單',
            'menus.create' => '新增選單',
            'menus.edit' => '編輯選單',
            'menus.delete' => '刪除選單',

            // 系統設定
            'settings.view' => '查看系統設定',
            'settings.edit' => '編輯系統設定',

            // 報表
            'reports.view' => '查看報表',
            'reports.export' => '匯出報表',
        ];
    }

    private function createDefaultRoles()
    {
        // 建立預設角色和權限分配
        $superAdmin = Role::firstOrCreate(['name' => 'super-admin']);
        $superAdmin->syncPermissions(Permission::all());

        $admin = Role::firstOrCreate(['name' => 'admin']);
        $admin->syncPermissions([
            'users.view', 'users.create', 'users.edit', 'users.approve',
            'roles.view', 'roles.create', 'roles.edit',
            'menus.view', 'menus.create', 'menus.edit',
            'settings.view',
            'reports.view', 'reports.export',
        ]);

        $user = Role::firstOrCreate(['name' => 'user']);
        $user->syncPermissions(['reports.view']);
    }
}
