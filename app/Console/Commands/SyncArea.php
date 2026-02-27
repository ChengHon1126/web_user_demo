<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Enums\Area;
use Exception;

class SyncArea extends Command
{
    // sail artisan app:sync-area
    // php artisan app:sync-area
    protected $signature = 'app:sync-area';
    protected $description = '同步區域到資料庫';

    public function handle()
    {
        $startTime = microtime(true);
        $this->info('開始同步區域資料...');

        try {
            // 取得區域結構定義
            $areas = $this->getAreaStructure();

            // 產生區域資料
            $this->generateAreas($areas);

            $endTime = microtime(true);
            $executionTime = round($endTime - $startTime, 2);

            $this->info("區域資料產生完成！執行時間：{$executionTime} 秒");

            // 顯示統計
            $this->showStatistics();

            return Command::SUCCESS;
        } catch (Exception $e) {
            $this->error("產生過程中發生錯誤：{$e->getMessage()}");
            return Command::FAILURE;
        }
    }

    // 區域結構定義
    private function getAreaStructure()
    {
        $areas = [];
        $order = 1;

        foreach (Area::cases() as $area) {
            $areas[] = [
                'area_no' => $area->value,
                'area_name' => $area->label(),
                'area_short' => $area->short(),
                'area_order' => $order++,
            ];
        }

        return $areas;
    }

    private function generateAreas($areas)
    {
        foreach ($areas as $area) {
            // 使用 upsert 避免重複
            DB::table('area')->upsert(
                [
                    'area_no' => $area['area_no'],
                    'area_name' => $area['area_name'],
                    'area_short' => $area['area_short'],
                    'area_order' => $area['area_order']
                ],
                ['area_no'], // 唯一鍵
                ['area_name', 'area_short', 'area_order'] // 要更新的欄位
            );

            $this->info("✓ 區域: {$area['area_no']} - {$area['area_name']}");
        }
    }

    private function showStatistics()
    {
        $totalAreas = DB::table('area')->count();

        $this->table(['項目', '數量'], [
            ['區域總數', $totalAreas]
        ]);

        // 顯示所有區域
        $this->info("\n📋 區域列表:");
        $areas = DB::table('area')->orderBy('area_order')->get();
        foreach ($areas as $area) {
            $this->line("  • {$area->area_no} - {$area->area_name}");
        }
    }
}
