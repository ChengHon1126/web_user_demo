<?php

namespace Database\Seeders;

use App\Models\TaiwanCity;
use App\Models\TaiwanRegion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;

class TaiwanAreaSeeder extends Seeder
{
    public function run()
    {
        // 讀取 JSON 檔案
        $json = File::get(storage_path('app/tmp/tw.json'));
        $data = json_decode($json, true);

        DB::beginTransaction();
        try {
            // 清空舊資料 (注意順序,先刪子表再刪父表)
            TaiwanRegion::query()->delete();
            TaiwanCity::query()->delete();

            $this->command->info('📊 開始匯入台灣縣市區域資料...');

            foreach ($data['cities'] as $index => $cityData) {
                // ✅ 建立縣市
                $city = TaiwanCity::create([
                    'name' => $cityData['name'],
                    'code' => $cityData['code'],
                    'area_no' => $cityData['area_no'] ?? null,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ]);

                $this->command->info("✅ [{$city->id}] {$city->name} (代碼: {$city->code})");

                // ✅ 建立區域
                $regionCount = 0;
                foreach ($cityData['region'] as $regionIndex => $regionData) {
                    TaiwanRegion::create([
                        'city_id' => $city->id,
                        'name' => $regionData['name'],
                        'code' => $regionData['code'],
                        'sort_order' => $regionIndex + 1,
                        'is_active' => true,
                    ]);
                    $regionCount++;
                }

                $this->command->line("   📍 新增 {$regionCount} 個區域");
            }

            DB::commit();

            $totalCities = TaiwanCity::count();
            $totalRegions = TaiwanRegion::count();

            $this->command->info('');
            $this->command->info('🎉 台灣縣市區域資料匯入完成!');
            $this->command->info("📊 縣市: {$totalCities} 個");
            $this->command->info("📊 區域: {$totalRegions} 個");
        } catch (\Exception $e) {
            DB::rollBack();
            $this->command->error('❌ 匯入失敗: ' . $e->getMessage());
            $this->command->error($e->getTraceAsString());
            throw $e;
        }
    }
}
