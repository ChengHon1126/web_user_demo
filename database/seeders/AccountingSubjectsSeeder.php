<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AccountingSubjectsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $subjects = [
            ['code' => '11-1', 'name' => '租金支出-辦公室'],
            ['code' => '11-2', 'name' => '租金支出-工廠'],
            ['code' => '11-3', 'name' => '租金支出-宿舍'],
            ['code' => '11-4', 'name' => '租金支出-倉庫'],
            ['code' => '11-5', 'name' => '租金支出-車輛'],
            ['code' => '11-6', 'name' => '租金支出-其他'],
            ['code' => '12',   'name' => '文具用品'],
            ['code' => '13-1', 'name' => '國內旅費'],
            ['code' => '13-2', 'name' => '國外旅費'],
            ['code' => '14-1', 'name' => '運費-文件'],
            ['code' => '14-2', 'name' => '運費-部品/零件'],
            ['code' => '14-3', 'name' => '運費-進出貨'],
            ['code' => '15',   'name' => '郵電費'],
            ['code' => '16',   'name' => '修繕費'],
            ['code' => '17',   'name' => '廣告費'],
            ['code' => '18',   'name' => '水電瓦斯費'],
            ['code' => '19',   'name' => '保險費'],
            ['code' => '20',   'name' => '交際費'],
            ['code' => '21',   'name' => '捐贈'],
            ['code' => '22',   'name' => '稅捐'],
            ['code' => '26',   'name' => '勞務費'],
            ['code' => '28',   'name' => '職工福利'],
            ['code' => '30',   'name' => '佣金支出'],
            ['code' => '31',   'name' => '訓練費'],
            ['code' => '33',   'name' => '保全費'],
            ['code' => '34',   'name' => '清潔費'],
            ['code' => '35',   'name' => '印刷品費'],
            ['code' => '36',   'name' => '書報雜誌'],
            ['code' => '39',   'name' => '材料費'],
            ['code' => '40-1', 'name' => '交通費-油資'],
            ['code' => '40-2', 'name' => '交通費-油資補助'],
            ['code' => '43',   'name' => '雜項購置'],
            ['code' => '88-1', 'name' => '其他費用-辦公費用'],
            ['code' => '88-2', 'name' => '其他費用-手續費'],
            ['code' => '88-3', 'name' => '其他費用-會費'],
            ['code' => '88-4', 'name' => '其他費用-股務費'],
            ['code' => '88-5', 'name' => '其他費用-服裝費'],
            ['code' => '88-6', 'name' => '其他費用-電腦軟體配件'],
            ['code' => '88-7', 'name' => '其他費用-雜費'],
        ];

        DB::table('accounting_subjects')->insert($subjects);
    }
}
