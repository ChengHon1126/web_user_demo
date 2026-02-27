<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $units = [
            ['code' => 'PCS', 'name' => '個', 'created_by' => 1, 'updated_by' => 1],
            ['code' => 'BOX', 'name' => '箱', 'created_by' => 1, 'updated_by' => 1],
            ['code' => 'KG',  'name' => '公斤', 'created_by' => 1, 'updated_by' => 1],
            ['code' => 'M',   'name' => '公尺', 'created_by' => 1, 'updated_by' => 1],
        ];

        foreach ($units as $unit) {
            \App\Models\Unit::create($unit);
        }
    }
}
