<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Dept;
use App\Models\T8Department;
use Exception;

class SyncDepartment extends Command
{
    //sail artisan app:sync-depts
    protected $signature = 'app:sync-depts';
    protected $description = '同步部門到資料庫';

    public function handle()
    {
        $startTime = microtime(true);
        $this->info('開始同步部門...');

        try {
            $depts = $this->getDeptStructure();
            $this->syncDepts($depts);
            $this->cleanupOldDepts($depts);

            $this->info("✅ 部門同步完成！執行時間：" . round(microtime(true) - $startTime, 2) . " 秒");
            $this->showStatistics();

            return Command::SUCCESS;
        } catch (Exception $e) {
            $this->error("同步過程中發生錯誤：{$e->getMessage()}");
            return Command::FAILURE;
        }
    }

    private function getDeptStructure()
    {
        // [dept_id, dept_name, parent_dept_id, leader_id, is_active]
        return [
            ['A10',   '總經理室',             '0001', 'M0001', 1],
            ['A11',   '勞安室',               'A10',  'M0003', 1],
            ['A110',  '會計暨主計處',          'A10',  'M0328', 1],
            ['A1101', '中區會計部',            'A110', 'M0328', 1],
            ['A1102', '南區會計部',            'A110', 'M0515', 1],
            ['A12',   '稽核室',               'A10',  'M0001', 1],
            ['A13',   '總工程師',              'A10',  'M0387', 1],
            ['A20',   '管理總處',              'A10',  'M0010', 1],
            ['A201',  '人力資源處',            'A20',  'M0419', 1],
            ['A2011', '人事行政部',            'A201', 'M0419', 1],
            ['A2012', '教育訓練中心',          'A201', 'M0008', 1],
            ['A2022', '財務暨股務部',          'A20',  'M0010', 1],
            ['A203',  '資訊處',               'A20',  'M0514', 1],
            ['A205',  '行政管理處',            'A20',  'M0003', 1],
            ['A2051', '庶務部',               'A205', 'M0003', 1],
            ['A2052', '法務部',               'A205', 'M0003', 1],
            ['A30',   '採購發包總處',          'A10',  'M0093', 1],
            ['A3011', '採購部',               'A30',  'M0093', 1],
            ['A3012', '工程發包部',            'A30',  'M0093', 1],
            ['A50',   '營銷總處',              'A10',  'M0006', 1],
            ['A501',  '工事技術支援管理處',     'A50',  'M0006', 1],
            ['A5011', '自裝部',               'A501', 'M0166', 1],
            ['A5012', '工事部',               'A501', 'M0166', 1],
            ['A502',  '宜花營銷處',            'A50',  'M0054', 1],
            ['A5021', '宜花新梯營銷部',        'A502', 'M0054', 1],
            ['A5022', '宜花契約部',            'A502', 'M0054', 1],
            ['A5023', '宜花工務部',            'A502', 'M0087', 1],
            ['A503',  '北區營銷處',            'A50',  'M0017', 1],
            ['A5031', '北區新梯營銷部',        'A503', 'M0017', 1],
            ['A5032', '北區工事部',            'A503', 'M0041', 1],
            ['A5033', '北區契約部',            'A503', 'M0017', 1],
            ['A5035', '北區維修保養部',        'A503', 'M0277', 1],
            ['A505',  '桃竹營銷處',            'A50',  'M0006', 1],
            ['A5051', '桃竹新梯營銷部',        'A505', 'M0006', 1],
            ['A5052', '桃竹工事部',            'A505', 'M0478', 1],
            ['A5053', '桃竹契約部',            'A505', 'M0029', 1],
            ['A5055', '桃竹維修保養部',        'A505', 'M0223', 1],
            ['A506',  '中區營銷處',            'A50',  'M0091', 1],
            ['A5061', '中區新梯營銷部',        'A506', 'M0091', 1],
            ['A5062', '中區工事部',            'A506', 'M0161', 1],
            ['A5063', '中區契約部',            'A506', 'M0091', 1],
            ['A5065', '中區維修保養部',        'A506', 'M0114', 1],
            ['A507',  '高屏營銷處',            'A50',  'M0033', 1],
            ['A5071', '高屏新梯營銷部',        'A507', 'M0033', 1],
            ['A5072', '高屏工事部',            'A507', 'M0100', 1],
            ['A5073', '高屏契約部',            'A507', 'M0065', 1],
            ['A5075', '高屏維修保養部',        'A507', 'M0077', 1],
            ['A508',  '嘉南營銷處',            'A50',  'M0066', 1],
            ['A5081', '嘉南新梯營銷部',        'A508', 'M0066', 1],
            ['A5082', '嘉南契約部',            'A508', 'M0066', 1],
            ['A5083', '嘉南工務部',            'A508', 'M0187', 1],
            ['A60',   '售後服務總處',          'A10',  'M0238', 1],
            ['A6011', '改造保養技術支援與培訓部', 'A60', 'M0200', 1],
            ['A6012', '契約管理部',            'A60',  'M0344', 1],
            ['A6013', '服務支援部',            'A60',  'M0238', 1],
            ['A6015', '工務物流管理部',        'A60',  'M0012', 1],
            ['A701',  '市場推廣處',            'A10',  'M0339', 1],
            ['A7011', '市場行銷部',            'A701', 'M0339', 1],
            ['A7012', '業務部',               'A701', 'M0339', 1],
            ['A80',   '技術中心暨廠務總處',    'A10',  'M0387', 1],
            ['A801',  '研發處',               'A80',  'M0242', 1],
            ['A802',  '廠務處',               'A80',  'M0093', 1],
            ['A8021', '廠務部',               'A802', 'M0093', 1],
            ['A8022', '設計部',               'A802', 'M0019', 1],
            ['A8023', '工廠倉庫管理部',        'A802', 'M0093', 1],
            ['A901',  '品証處',               'A10',  'M0532', 1],
            ['A9011', '工務品保部',            'A901', 'M0414', 1],
            ['A9012', '製造品保部',            'A901', 'M0532', 1],
            ['A9013', '北區工務品保部',        'A901', 'M0532', 1],
            ['A9014', '中南區工務品保部',      'A901', 'M0434', 1],
        ];
    }

    private function syncDepts($depts)
    {
        $this->info('➊ 同步部門...');

        $currentDeptIds = collect($depts)->pluck(0)->toArray();
        $existingDeptIds = T8Department::whereIn('dept_id', $currentDeptIds)->pluck('dept_id')->toArray();
        $newDeptIds = array_diff($currentDeptIds, $existingDeptIds);

        if (!empty($newDeptIds)) {
            $this->info("🆕 新增的部門 (" . count($newDeptIds) . " 個):");
            foreach ($newDeptIds as $deptId) {
                $dept = collect($depts)->firstWhere(0, $deptId);
                $this->line("  + [{$deptId}] {$dept[1]} (上層：{$dept[2]})");
            }
        } else {
            $this->info("✓ 沒有新的部門需要新增");
        }

        $deptData = collect($depts)->map(function ($dept) {
            return [
                'dept_id'        => $dept[0],
                'dept_name'      => $dept[1],
                'parent_dept_id' => $dept[2],
                'is_active'      => $dept[4],
                'created_by'     => 'system',
                'updated_by'     => 'system',
                'created_at'     => now(),
                'updated_at'     => now(),
            ];
        })->toArray();

        T8Department::upsert(
            $deptData,
            ['dept_id'],
            ['dept_name', 'parent_dept_id',  'is_active', 'updated_by', 'updated_at']
        );

        $this->info("✓ 批量同步 " . count($deptData) . " 個部門");
    }

    private function cleanupOldDepts($currentDepts)
    {
        $this->info('🧹 清理過期的部門...');

        $currentDeptIds = collect($currentDepts)->pluck(0)->toArray();
        $oldDepts = T8Department::whereNotIn('dept_id', $currentDeptIds)->get();

        if ($oldDepts->count() > 0) {
            $this->warn("❌ 發現過期的部門 ({$oldDepts->count()} 個):");
            foreach ($oldDepts as $dept) {
                $this->line("  - [{$dept->dept_id}] {$dept->dept_name}");
            }

            if ($this->confirm('是否要刪除這些過期的部門？', true)) {
                foreach ($oldDepts as $dept) {
                    $dept->delete();
                }
                $this->info("✅ 已刪除 {$oldDepts->count()} 個過期部門");
            } else {
                $this->info("✓ 保留所有過期的部門");
            }
        } else {
            $this->info("✓ 沒有發現過期的部門");
        }
    }

    private function showStatistics()
    {
        $this->table(['項目', '數量'], [
            ['部門總數', T8Department::count()],
        ]);
    }
}