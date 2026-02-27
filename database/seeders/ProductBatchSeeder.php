<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductBatchSeeder extends Seeder
{
    public function run(): void
    {
        $batches = [
            ['product_id' => 2, 'warehouse_id' => 1, 'batch_no' => 'B20240101', 'qty' => 100, 'manufacture_date' => '2024-01-01', 'expiry_date' => '2026-01-01', 'created_by' => 1, 'updated_by' => 1],
            ['product_id' => 2, 'warehouse_id' => 1, 'batch_no' => 'B20240601', 'qty' => 100, 'manufacture_date' => '2024-06-01', 'expiry_date' => '2026-06-01', 'created_by' => 1, 'updated_by' => 1],
            ['product_id' => 5, 'warehouse_id' => 1, 'batch_no' => 'B20241001', 'serial_no' => 'SN00001', 'qty' => 1, 'manufacture_date' => '2024-10-01', 'expiry_date' => null, 'created_by' => 1, 'updated_by' => 1],
            ['product_id' => 5, 'warehouse_id' => 1, 'batch_no' => 'B20241001', 'serial_no' => 'SN00002', 'qty' => 1, 'manufacture_date' => '2024-10-01', 'expiry_date' => null, 'created_by' => 1, 'updated_by' => 1],
        ];

        foreach ($batches as $batch) {
            \App\Models\ProductBatch::create($batch);
        }
    }
}
