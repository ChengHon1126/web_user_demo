<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
//php artisan db:seed --class="Database\\Seeders\\BonusSystemSeeder"
class BonusSystemSeeder extends Seeder
{
    public function run()
    {
        // $version_3_0_1_id = DB::table('bonus_versions')->where('version', '3.0')->value('id');
        // $strategy_customer_id = DB::table('contract_types')->where('code', 'strategy_customer')->value('id');
        // DB::table('new_bonus_rules')->insert([
        //     [
        //         'bonus_version_id' => $version_3_0_1_id,
        //         'contract_type_id' => $strategy_customer_id,
        //         'elevator_type_id' => null,
        //         'customer_type_id' => null,
        //         'discount_min' => null,
        //         'discount_max' => 1.0,
        //         'bonus_rate' => 0.007,
        //         'bonus_multiplier' => 1,
        //         'is_active' => true,
        //         'created_at' => now(),
        //         'updated_at' => now(),
        //     ]
        // ]);
        // exit();
        try {
            DB::transaction(function () {
                $this->seedBonusVersions();
                $this->seedContractTypes();
                $this->seedElevatorTypes();
                $this->seedCustomerTypes();
                $this->seedBonusTypes();
                $this->seedPaymentStages();
                $this->seedBonusCalculationRules();
                $this->seedManagerBonusRules();
                $this->seedSpecialPersonnelBonusRules();
                $this->seedQaBonusRules();
                $this->seedBonusPaymentMappings();
            });
        } catch (\Throwable $e) {
            echo "Seeding error: {$e->getMessage()}\n";
        }
    }

    private function seedBonusVersions()
    {
        DB::table('bonus_versions')->insert([
            [
                'version' => '1.0',
                'type' => 1,
                'name' => '基礎版本',
                'description' => '最初的獎金計算版本',
                'effective_date' => '2023-01-01',
                'expiry_date' => '2023-07-31',
                'is_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'version' => '1.1',
                'type' => 1,
                'name' => '112/08/01-112/12/31特殊版本',
                'description' => '平台梯、強區梯、客梯獎金水庫 * 2',
                'effective_date' => '2023-08-01',
                'expiry_date' => '2023-12-31',
                'is_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'version' => '2.0',
                'type' => 1,
                'name' => '基於折扣率的版本',
                'description' => '根據折扣率計算不同的獎金比例',
                'effective_date' => '2024-01-01',
                'expiry_date' => '2024-06-30',
                'is_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'type' => 1,
                'version' => '2.0.1',
                'name' => 'T8版本',
                'description' => '113/07/01簽訂的合約',
                'effective_date' => '2024-07-01',
                'expiry_date' => null,
                'is_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'type' => 1,
                'version' => '2.0.2',
                'name' => 'M0361/M0248特殊版本',
                'description' => 'M0361每台電梯提成0.001，M0248獎金一律0.7%',
                'effective_date' => '2024-07-26',
                'expiry_date' => '2025-01-08',
                'is_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'type' => 1,
                'version' => '2.0.3',
                'name' => '113/01/01-113/06/30版本',
                'description' => '平台、強區(≥72)、貨梯(≥75)獎金翻倍',
                'effective_date' => '2024-01-01',
                'expiry_date' => '2024-06-30',
                'is_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'type' => 1,
                'version' => '2.1',
                'name' => '2.1版本',
                'description' => '新增介紹客戶類型，調整貨梯和平台梯比例',
                'effective_date' => '2024-10-08',
                'expiry_date' => '2024-12-31',
                'is_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'type' => 1,
                'version' => '2.1.1',
                'name' => '2.1.1版本',
                'description' => 'M0248獎金回歸正常營業員計算',
                'effective_date' => '2025-01-01',
                'expiry_date' => '2025-04-30',
                'is_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            [
                'type' => 1,
                'version' => '3.0',
                'name' => '3.0版本',
                'description' => '將2000元依照收款比例平分在各個款項',
                'effective_date' => '2025-05-01',
                'expiry_date' => null,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    private function seedContractTypes()
    {
        DB::table('contract_types')->insert([
            [
                'code' => 'strategy_customer',
                'name' => '戰略客戶',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'general_customer',
                'name' => '一般客戶',
                'sort_order' => 2,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'introduce_customer',
                'name' => '介紹客戶',
                'sort_order' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    private function seedElevatorTypes()
    {
        DB::table('elevator_types')->insert([
            [
                'code' => 'passenger',
                'name' => '客梯',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'cargo',
                'name' => '貨梯',
                'sort_order' => 2,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'dumbwaiter',
                'name' => '小電梯',
                'sort_order' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'flatbase',
                'name' => '平台梯',
                'sort_order' => 4,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'positive_drive',
                'name' => '強驅梯',
                'sort_order' => 5,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'escalator',
                'name' => '手扶梯',
                'sort_order' => 6,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    private function seedCustomerTypes()
    {
        DB::table('customer_types')->insert([
            [
                'code' => 'new_customer',
                'name' => '新客戶',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'old_customer',
                'name' => '舊客戶',
                'sort_order' => 2,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    private function seedBonusTypes()
    {
        DB::table('bonus_types')->insert([
            ['code' => '4', 'name' => '訂金獎金', 'category' => 'sales', 'description' => '營銷人員訂金階段獎金', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '5', 'name' => '二次款獎金', 'category' => 'sales', 'description' => '營銷人員二次款階段獎金', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '6', 'name' => '貨抵工地獎金', 'category' => 'sales', 'description' => '營銷人員貨抵工地階段獎金', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '7', 'name' => '安裝獎金', 'category' => 'sales', 'description' => '營銷人員安裝階段獎金', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '8', 'name' => '試車獎金', 'category' => 'sales', 'description' => '營銷人員試車階段獎金', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '9', 'name' => '關檢驗收獎金', 'category' => 'sales', 'description' => '營銷人員關檢驗收階段獎金', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '10', 'name' => '交車獎金', 'category' => 'sales', 'description' => '營銷人員交車階段獎金', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '11', 'name' => '區域經理訂金獎金', 'category' => 'manager', 'description' => '區域經理訂金階段獎金', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '12', 'name' => '區域經理貨抵工地獎金', 'category' => 'manager', 'description' => '區域經理貨抵工地階段獎金', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '13', 'name' => '品保確認獎金', 'category' => 'qa', 'description' => '品保確認發放獎金', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '14', 'name' => '尾款獎金', 'category' => 'sales', 'description' => '營銷人員尾款階段獎金', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '15', 'name' => '副總訂金獎金', 'category' => 'vp', 'description' => '副總訂金階段獎金', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '16', 'name' => '副總二次款獎金', 'category' => 'vp', 'description' => '副總二次款階段獎金', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '17', 'name' => '副總貨抵工地獎金', 'category' => 'vp', 'description' => '副總貨抵工地階段獎金', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '18', 'name' => '副總安裝獎金', 'category' => 'vp', 'description' => '副總安裝階段獎金', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '19', 'name' => '副總試車獎金', 'category' => 'vp', 'description' => '副總試車階段獎金', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '20', 'name' => '副總關檢驗收獎金', 'category' => 'vp', 'description' => '副總關檢驗收階段獎金', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '21', 'name' => '副總交車獎金', 'category' => 'vp', 'description' => '副總交車階段獎金', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '22', 'name' => '副總尾款獎金', 'category' => 'vp', 'description' => '副總尾款階段獎金', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    private function seedPaymentStages()
    {
        DB::table('payment_stages')->insert([
            ['code' => '1', 'name' => '訂金', 'due_code' => '100', 'sort_order' => 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '2', 'name' => '二次款', 'due_code' => '200', 'sort_order' => 2, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '3', 'name' => '貨抵工地', 'due_code' => '300', 'sort_order' => 3, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '4', 'name' => '安裝', 'due_code' => '400', 'sort_order' => 4, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '5', 'name' => '試車', 'due_code' => '500', 'sort_order' => 5, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '6', 'name' => '關檢驗收', 'due_code' => '600', 'sort_order' => 6, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '7', 'name' => '交車', 'due_code' => '700', 'sort_order' => 7, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '8', 'name' => '尾款', 'due_code' => '800', 'sort_order' => 8, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    private function seedBonusCalculationRules()
    {
        // 版本 3.0 - 一般客戶 - 新客戶 - 客梯
        $version_3_0_1_id = DB::table('bonus_versions')->where('version', '3.0')->value('id');
        $strategy_customer_id = DB::table('contract_types')->where('code', 'strategy_customer')->value('id');
        $general_customer_id = DB::table('contract_types')->where('code', 'general_customer')->value('id');
        $new_customer_id = DB::table('customer_types')->where('code', 'new_customer')->value('id');
        $old_customer_id = DB::table('customer_types')->where('code', 'old_customer')->value('id');
        $passenger_id = DB::table('elevator_types')->where('code', 'passenger')->value('id');
        $cargo_id = DB::table('elevator_types')->where('code', 'cargo')->value('id');
        $flatbase_id = DB::table('elevator_types')->where('code', 'flatbase')->value('id');
        $dumbwaiter_id = DB::table('elevator_types')->where('code', 'dumbwaiter')->value('id');
        $positive_drive_id = DB::table('elevator_types')->where('code', 'positive_drive')->value('id');
        $escalator_id = DB::table('elevator_types')->where('code', 'escalator')->value('id');

        // 新客戶 - 客梯
        DB::table('new_bonus_rules')->insert([
            [
                'bonus_version_id' => $version_3_0_1_id,
                'contract_type_id' => $general_customer_id,
                'elevator_type_id' => $passenger_id,
                'customer_type_id' => $new_customer_id,
                'discount_min' => 1.0,
                'discount_max' => null,
                'bonus_rate' => 0.025,
                'bonus_multiplier' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'bonus_version_id' => $version_3_0_1_id,
                'contract_type_id' => $general_customer_id,
                'elevator_type_id' => $passenger_id,
                'customer_type_id' => $new_customer_id,
                'discount_min' => 0.9,
                'discount_max' => 0.999,
                'bonus_rate' => 0.023,
                'bonus_multiplier' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'bonus_version_id' => $version_3_0_1_id,
                'contract_type_id' => $general_customer_id,
                'elevator_type_id' => $passenger_id,
                'customer_type_id' => $new_customer_id,
                'discount_min' => 0.75,
                'discount_max' => 0.899,
                'bonus_rate' => 0.02,
                'bonus_multiplier' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'bonus_version_id' => $version_3_0_1_id,
                'contract_type_id' => $general_customer_id,
                'elevator_type_id' => $passenger_id,
                'customer_type_id' => $new_customer_id,
                'discount_min' => 0,
                'discount_max' => 0.749,
                'bonus_rate' => 0.013,
                'bonus_multiplier' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // 新客戶 - 貨梯
        DB::table('new_bonus_rules')->insert([
            [
                'bonus_version_id' => $version_3_0_1_id,
                'contract_type_id' => $general_customer_id,
                'elevator_type_id' => $cargo_id,
                'customer_type_id' => $new_customer_id,
                'discount_min' => 1.0,
                'discount_max' => null,
                'bonus_rate' => 0.045,
                'bonus_multiplier' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'bonus_version_id' => $version_3_0_1_id,
                'contract_type_id' => $general_customer_id,
                'elevator_type_id' => $cargo_id,
                'customer_type_id' => $new_customer_id,
                'discount_min' => 0.9,
                'discount_max' => 0.999,
                'bonus_rate' => 0.041,
                'bonus_multiplier' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'bonus_version_id' => $version_3_0_1_id,
                'contract_type_id' => $general_customer_id,
                'elevator_type_id' => $cargo_id,
                'customer_type_id' => $new_customer_id,
                'discount_min' => 0.75,
                'discount_max' => 0.899,
                'bonus_rate' => 0.035,
                'bonus_multiplier' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'bonus_version_id' => $version_3_0_1_id,
                'contract_type_id' => $general_customer_id,
                'elevator_type_id' => $cargo_id,
                'customer_type_id' => $new_customer_id,
                'discount_min' => 0,
                'discount_max' => 0.749,
                'bonus_rate' => 0.025,
                'bonus_multiplier' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // 舊客戶 - 客梯
        DB::table('new_bonus_rules')->insert([
            [
                'bonus_version_id' => $version_3_0_1_id,
                'contract_type_id' => $general_customer_id,
                'elevator_type_id' => $passenger_id,
                'customer_type_id' => $old_customer_id,
                'discount_min' => 1.0,
                'discount_max' => null,
                'bonus_rate' => 0.02,
                'bonus_multiplier' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'bonus_version_id' => $version_3_0_1_id,
                'contract_type_id' => $general_customer_id,
                'elevator_type_id' => $passenger_id,
                'customer_type_id' => $old_customer_id,
                'discount_min' => 0.9,
                'discount_max' => 0.999,
                'bonus_rate' => 0.018,
                'bonus_multiplier' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'bonus_version_id' => $version_3_0_1_id,
                'contract_type_id' => $general_customer_id,
                'elevator_type_id' => $passenger_id,
                'customer_type_id' => $old_customer_id,
                'discount_min' => 0.75,
                'discount_max' => 0.899,
                'bonus_rate' => 0.015,
                'bonus_multiplier' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'bonus_version_id' => $version_3_0_1_id,
                'contract_type_id' => $general_customer_id,
                'elevator_type_id' => $passenger_id,
                'customer_type_id' => $old_customer_id,
                'discount_min' => 0,
                'discount_max' => 0.749,
                'bonus_rate' => 0.008,
                'bonus_multiplier' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('new_bonus_rules')->insert([
            [
                'bonus_version_id' => $version_3_0_1_id,
                'contract_type_id' => $strategy_customer_id,
                'elevator_type_id' => null,
                'customer_type_id' => null,
                'discount_min' => null,
                'discount_max' => 1.0,
                'bonus_rate' => 0.007,
                'bonus_multiplier' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);

        // ... 可以繼續添加其他規則
        // 為了簡化，這裡只示範部分規則
    }

    private function seedManagerBonusRules()
    {
        $version_3_0_1_id = DB::table('bonus_versions')->where('version', '3.0')->value('id');
        $general_customer_id = DB::table('contract_types')->where('code', 'general_customer')->value('id');
        $strategy_customer_id = DB::table('contract_types')->where('code', 'strategy_customer')->value('id');
        $deposit_stage_id = DB::table('payment_stages')->where('code', '1')->value('id');
        $shipping_stage_id = DB::table('payment_stages')->where('code', '3')->value('id');

        DB::table('manager_new_bonus_rules')->insert([
            [
                'bonus_version_id' => $version_3_0_1_id,
                'contract_type_id' => $general_customer_id,
                'payment_stage_id' => $deposit_stage_id,
                'bonus_amount' => 600,
                'bonus_percentage' => 50,
                'payment_condition' => '訂金已收款100%，發放總獎金50%',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'bonus_version_id' => $version_3_0_1_id,
                'contract_type_id' => $general_customer_id,
                'payment_stage_id' => $shipping_stage_id,
                'bonus_amount' => 600,
                'bonus_percentage' => 50,
                'payment_condition' => '貨到工地款(含)之前所有款項已收款100%，發放總獎金50%',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'bonus_version_id' => $version_3_0_1_id,
                'contract_type_id' => $strategy_customer_id,
                'payment_stage_id' => $deposit_stage_id,
                'bonus_amount' => 400,
                'bonus_percentage' => 50,
                'payment_condition' => '訂金已收款100%，發放總獎金50%',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    private function seedSpecialPersonnelBonusRules()
    {
        $version_3_0_1_id = DB::table('bonus_versions')->where('version', '3.0')->value('id');

        // M0361 副總獎金規則
        for ($i = 1; $i <= 8; $i++) {
            $user = User::where('account_id', 'M0361')->first();
            $stage_id = DB::table('payment_stages')->where('code', (string)$i)->value('id');
            DB::table('special_personnel_bonus_rules')->insert([
                'bonus_version_id' => $version_3_0_1_id,
                'user_id' => $user->id,
                'rule_type' => 'per_stage',
                'bonus_rate' => 0.001,
                'fixed_amount' => null,
                'payment_stage_id' => $stage_id,
                'effective_date' => '2024-07-26',
                'expiry_date' => null,
                'remarks' => '副總每階段獎金：階段金額 * 0.001',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function seedQaBonusRules()
    {
        $version_3_0_1_id = DB::table('bonus_versions')->where('version', '3.0')->value('id');
        $version_3_0_id = DB::table('bonus_versions')->where('version', '3.0')->value('id');

        DB::table('qa_bonus_rules')->insert([
            [
                'bonus_version_id' => $version_3_0_id,
                'bonus_amount' => 2000,
                'deduction_method' => 'deferred',
                'deduction_rule' => '從第一筆開始遞延扣款，若第一筆不足則繼續扣第二筆',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'bonus_version_id' => $version_3_0_1_id,
                'bonus_amount' => 2000,
                'deduction_method' => 'proportional',
                'deduction_rule' => '依照各階段收款比例平分扣除2000元',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    private function seedBonusPaymentMappings()
    {
        $version_3_0_1_id = DB::table('bonus_versions')->where('version', '3.0')->value('id');

        // 營銷人員獎金映射
        $sales_mappings = [
            ['bonus_type' => '4', 'payment_stage' => '1', 'regulation' => '訂金已收款{pay_scale}%，發放總獎金{pay_scale}%'],
            ['bonus_type' => '5', 'payment_stage' => '2', 'regulation' => '二次已收款{pay_scale}%，發放總獎金{pay_scale}%'],
            ['bonus_type' => '6', 'payment_stage' => '3', 'regulation' => '出貨前期所有款項已收齊，且出貨款已收款{pay_scale}%，發放總獎金{pay_scale}%'],
            ['bonus_type' => '7', 'payment_stage' => '4', 'regulation' => '安裝已收款{pay_scale}%，發放總獎金{pay_scale}%'],
            ['bonus_type' => '8', 'payment_stage' => '5', 'regulation' => '試車已收款{pay_scale}%，發放總獎金{pay_scale}%'],
            ['bonus_type' => '9', 'payment_stage' => '6', 'regulation' => '關檢驗收已收款{pay_scale}%，發放總獎金{pay_scale}%'],
            ['bonus_type' => '10', 'payment_stage' => '7', 'regulation' => '交車已收款{pay_scale}%，發放總獎金{pay_scale}%'],
            ['bonus_type' => '14', 'payment_stage' => '8', 'regulation' => '尾款已收款{pay_scale}%，發放總獎金{pay_scale}%'],
        ];

        foreach ($sales_mappings as $index => $mapping) {
            $bonus_type_id = DB::table('bonus_types')->where('code', $mapping['bonus_type'])->value('id');
            $payment_stage_id = DB::table('payment_stages')->where('code', $mapping['payment_stage'])->value('id');

            DB::table('bonus_payment_mappings')->insert([
                'bonus_version_id' => $version_3_0_1_id,
                'bonus_type_id' => $bonus_type_id,
                'payment_stage_id' => $payment_stage_id,
                'regulation_template' => $mapping['regulation'],
                'sort_order' => $index + 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 副總獎金映射
        $vp_mappings = [
            ['bonus_type' => '15', 'payment_stage' => '1', 'regulation' => '訂金已收齊，發放副總 階段金額*0.001 獎金'],
            ['bonus_type' => '16', 'payment_stage' => '2', 'regulation' => '二次款已收齊，發放副總 階段金額*0.001 獎金'],
            ['bonus_type' => '17', 'payment_stage' => '3', 'regulation' => '貨抵工地款已收齊，發放副總 階段金額*0.001 獎金'],
            ['bonus_type' => '18', 'payment_stage' => '4', 'regulation' => '安裝已收齊，發放副總 階段金額*0.001 獎金'],
            ['bonus_type' => '19', 'payment_stage' => '5', 'regulation' => '試車款已收齊，發放副總 階段金額*0.001 獎金'],
            ['bonus_type' => '20', 'payment_stage' => '6', 'regulation' => '關檢驗收款已收齊，發放副總 階段金額*0.001 獎金'],
            ['bonus_type' => '21', 'payment_stage' => '7', 'regulation' => '交車款已收齊，發放副總 階段金額*0.001 獎金'],
            ['bonus_type' => '22', 'payment_stage' => '8', 'regulation' => '尾款已收齊，發放副總 階段金額*0.001 獎金'],
        ];

        foreach ($vp_mappings as $index => $mapping) {
            $bonus_type_id = DB::table('bonus_types')->where('code', $mapping['bonus_type'])->value('id');
            $payment_stage_id = DB::table('payment_stages')->where('code', $mapping['payment_stage'])->value('id');

            DB::table('bonus_payment_mappings')->insert([
                'bonus_version_id' => $version_3_0_1_id,
                'bonus_type_id' => $bonus_type_id,
                'payment_stage_id' => $payment_stage_id,
                'regulation_template' => $mapping['regulation'],
                'sort_order' => $index + 9,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
