<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Role;
use App\Models\T8Post;
use Exception;

class SyncPost extends Command
{
    //sail artisan app:sync-post
    protected $signature = 'app:sync-post';
    protected $description = '同步職位到資料庫';

    public function handle()
    {
        $startTime = microtime(true);
        $this->info('開始同步職位...');

        try {
            $roles = $this->getRoleStructure();
            $this->syncRoles($roles);
            $this->cleanupOldRoles($roles);

            $this->info("✅ 職位同步完成！執行時間：" . round(microtime(true) - $startTime, 2) . " 秒");
            $this->showStatistics();

            return Command::SUCCESS;
        } catch (Exception $e) {
            $this->error("同步過程中發生錯誤：{$e->getMessage()}");
            return Command::FAILURE;
        }
    }

    private function getRoleStructure()
    {
        return [
            ['0001', '董事長'],
            ['0002', '總經理'],
            ['0003', '副總'],
            ['0004', '董事長特助'],
            ['0005', '協理'],
            ['0006', '行銷管理協理'],
            ['0007', '人資法務協理'],
            ['0008', '資訊協理'],
            ['0009', '處長'],
            ['0010', '經理'],
            ['0011', '維修保養經理'],
            ['0012', '銷售專案經理'],
            ['0013', '設計專案經理'],
            ['0014', '新梯營銷經理'],
            ['0015', '營銷專案經理'],
            ['0016', '工務經理'],
            ['0017', '工地專案經理'],
            ['0018', '工務安裝專案經理'],
            ['0019', '工務安裝經理'],
            ['0020', '產品公關主任'],
            ['0021', '會計主任'],
            ['0022', '銷售主任'],
            ['0023', '契約銷售主任'],
            ['0024', '維修保養組長'],
            ['0025', '試車組長'],
            ['0026', '工務組長'],
            ['0027', '工務品保工程師'],
            ['0028', '資深資訊工程師'],
            ['0029', '資深電氣設計工程師'],
            ['0030', '繪圖工程師'],
            ['0031', '營業繪圖工程師'],
            ['0032', '電氣設計工程師'],
            ['0033', '資訊工程師'],
            ['0034', '設計研發工程師'],
            ['0035', '維修保養工程師'],
            ['0036', '工務行政專員'],
            ['0037', '工勘專員'],
            ['0038', '人力資源專員'],
            ['0039', '生管專員'],
            ['0040', '安裝專員'],
            ['0041', '安裝調適專員'],
            ['0042', '汰改專員'],
            ['0043', '試車專員'],
            ['0044', '汰改調試專員'],
            ['0045', '契約銷售專員'],
            ['0046', '客服專員'],
            ['0047', '倉管專員'],
            ['0048', '秘書'],
            ['0049', '財務專員'],
            ['0050', '高階主管司機'],
            ['0051', '會計專員'],
            ['0052', '業務助理專員'],
            ['0053', '業務專員'],
            ['0054', '資材採購專員'],
            ['0055', '區主管'],
            ['0056', '區組長'],
            ['0057', '總工程師'],
            ['0058', '主任'],
            ['0059', '工讀生'],
            ['0060', '工務助理專員'],
            ['0061', '安裝技師助理'],
            ['0062', '特助'],
            ['0063', '研發工程師'],
            ['0064', '專案經理'],
            ['0065', '顧問'],
            ['0066', '工程進度主任'],
            ['0067', '工程勘查主任'],
            ['0068', '故障維修專員'],
            ['0069', '職安專員'],
            ['0070', '行政助理'],
            ['0071', '總務行政專員'],
            ['0072', '倉儲主任'],
            ['0073', '技術員'],
            ['0074', '副組長'],
            ['0075', '董事長特助'],
            ['0076', '試車組長'],
            ['0077', '約聘業務助理'],
            ['0078', '工勘助理'],
            ['0079', '客服主任'],
            ['0080', '襄理'],
            ['0081', '工程助理'],
            ['0082', '試車助理'],
            ['0083', '倉管組長'],
            ['0084', '資深人力資源專員'],
            ['0085', '資深經理'],
            ['0086', '工務主任'],
            ['0087', '行政專員'],
            ['0088', '總經理特助'],
            ['0089', '翻譯專員'],
            ['0090', '倉儲專員'],
            ['0091', '資深工程師'],
            ['0092', '倉庫組長'],
            ['0093', '物管專員'],
            ['0094', '安裝試車專員'],
            ['0095', '銷售經理'],
        ];
    }

    private function syncRoles($roles)
    {
        $this->info('➊ 同步職位角色...');

        $currentRoleIds = collect($roles)->pluck(0)->toArray();
        $existingRoleIds = T8Post::whereIn('post_id', $currentRoleIds)->pluck('post_id')->toArray();
        $newRoleIds = array_diff($currentRoleIds, $existingRoleIds);

        if (!empty($newRoleIds)) {
            $this->info("🆕 新增的職位 (" . count($newRoleIds) . " 個):");
            foreach ($newRoleIds as $roleId) {
                $role = collect($roles)->firstWhere(0, $roleId);
                $this->line("  + [{$roleId}] {$role[1]}");
            }
        } else {
            $this->info("✓ 沒有新的職位需要新增");
        }

        $roleData = collect($roles)->map(function ($role) {
            return [
                'post_id'   => $role[0],
                'post_name' => $role[1],
                'created_by'   => 'system',
                'updated_by'   => 'system',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        })->toArray();

        T8Post::upsert(
            $roleData,
            ['post_id'],
            ['post_name', 'updated_by', 'updated_at']
        );

        $this->info("✓ 批量同步 " . count($roleData) . " 個職位");
    }

    private function cleanupOldRoles($currentRoles)
    {
        $this->info('🧹 清理過期的職位...');

        $currentRoleIds = collect($currentRoles)->pluck(0)->toArray();
        $oldRoles = T8Post::whereNotIn('post_id', $currentRoleIds)->get();

        if ($oldRoles->count() > 0) {
            $this->warn("❌ 發現過期的職位 ({$oldRoles->count()} 個):");
            foreach ($oldRoles as $role) {
                $this->line("  - [{$role->post_id}] {$role->post_name}");
            }

            if ($this->confirm('是否要刪除這些過期的職位？', true)) {
                foreach ($oldRoles as $role) {
                    $role->delete();
                }
                $this->info("✅ 已刪除 {$oldRoles->count()} 個過期職位");
            } else {
                $this->info("✓ 保留所有過期的職位");
            }
        } else {
            $this->info("✓ 沒有發現過期的職位");
        }
    }

    private function showStatistics()
    {
        $this->table(['項目', '數量'], [
            ['職位總數', T8Post::count()],
        ]);
    }
}