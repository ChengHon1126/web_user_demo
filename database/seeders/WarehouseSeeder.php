<?php

namespace Database\Seeders;

use App\Models\Warehouse;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class WarehouseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $warehouses = [
            ['code' => 'WH01', 'name' => '台北倉', 'address' => '台北市中山區XX路1號'],
            ['code' => 'WH02', 'name' => '台中倉', 'address' => '台中市西區XX路2號'],
            ['code' => 'WH03', 'name' => '高雄倉', 'address' => '高雄市前鎮區XX路3號'],
        ];

        foreach ($warehouses as $warehouse) {
            \App\Models\Warehouse::create($warehouse);
        }
    }
}
