<?php

namespace App\Console\Commands;

use App\Models\T8Person;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DemoSetUpCommand extends Command
{
    protected $signature = 'app:demo-setup';
    protected $description = '初始化 Demo 環境（同步選單、角色等）';

    public function handle()
    {
        $this->info('🚀 開始初始化 Demo 環境...');

        $this->call('migrate:fresh');  // 如果需要的話
        $this->call('app:sync-area');
        $this->call('app:sync-menu');
        $this->call('app:sync-depts');  // 職位
        $this->call('app:sync-post');  // 職位
        $this->call('app:sync-roles');  // 角色
        $this->call('app:sync-permissions');  // 你說要跑兩次
        // $this->call('app:sync-menu');  // 你說要跑兩次

        $pwd = '123';
        // 建立 admin user 資料
        User::create([
            'account_id' => 'admin',
            'name' => '管理員',
            'email' => 'admin@mail.com',
            'password' => bcrypt($pwd), // 密碼
            'is_admin' => true,
        ]);

        T8Person::create([
            'person_id' => 'admin',
            'dept_id' => 'A10',
            'post_id' => '0033',
            'person_name' => '管理員',
            'person_email' => 'admin@mail.com',
            'is_active' => 1,
            'created_by' => 'system',
            'updated_by' => 'system',
        ]);     

        DB::table('model_has_roles')->insert([
            'role_id' => 1, // 管理員角色 ID
            'model_type' => User::class,
            'model_id' => 1, // admin user ID
        ]);   
    
        $this->info('✅ Demo 環境初始化完成！');
    }
}