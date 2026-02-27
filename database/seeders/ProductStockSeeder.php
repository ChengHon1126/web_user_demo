<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductStockSeeder extends Seeder
{
    public function run(): void
    {
        $stocks = [
            ['product_id' => 1, 'warehouse_id' => 1, 'qty' => 500, 'created_by' => 1, 'updated_by' => 1],
            ['product_id' => 1, 'warehouse_id' => 2, 'qty' => 300, 'created_by' => 1, 'updated_by' => 1],
            ['product_id' => 2, 'warehouse_id' => 1, 'qty' => 200, 'created_by' => 1, 'updated_by' => 1],
            ['product_id' => 3, 'warehouse_id' => 1, 'qty' => 50, 'created_by' => 1, 'updated_by' => 1],
            ['product_id' => 3, 'warehouse_id' => 3, 'qty' => 30, 'created_by' => 1, 'updated_by' => 1],
            ['product_id' => 4, 'warehouse_id' => 2, 'qty' => 80, 'created_by' => 1, 'updated_by' => 1],
            ['product_id' => 5, 'warehouse_id' => 1, 'qty' => 15, 'created_by' => 1, 'updated_by' => 1],
        ];

        foreach ($stocks as $stock) {
            \App\Models\ProductStock::create($stock);
        }
    }
}
