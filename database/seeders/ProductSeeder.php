<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'code' => 'P001',
                'name' => '電阻 10K',
                'spec' => '1/4W',
                'barcode' => '4710000001',
                'category_id' => 1,
                'unit_id' => 1,
                'cost' => 0.5,
                'price' => 1.0,
                'min_stock' => 100,
                'max_stock' => 1000,
                'is_batch' => false,
                'is_serial' => false,
            ],
            [
                'code' => 'P002',
                'name' => '電容 100uF',
                'spec' => '25V',
                'barcode' => '4710000002',
                'category_id' => 1,
                'unit_id' => 1,
                'cost' => 1.5,
                'price' => 3.0,
                'min_stock' => 50,
                'max_stock' => 500,
                'is_batch' => true,
                'is_serial' => false,
            ],
            [
                'code' => 'P003',
                'name' => '螺絲 M3x10',
                'spec' => '不鏽鋼',
                'barcode' => '4710000003',
                'category_id' => 2,
                'unit_id' => 2,
                'cost' => 50,
                'price' => 80,
                'min_stock' => 10,
                'max_stock' => 100,
                'is_batch' => false,
                'is_serial' => false,
            ],
            [
                'code' => 'P004',
                'name' => '包裝紙箱 A4',
                'spec' => '五層',
                'barcode' => '4710000004',
                'category_id' => 3,
                'unit_id' => 2,
                'cost' => 25,
                'price' => 40,
                'min_stock' => 20,
                'max_stock' => 200,
                'is_batch' => false,
                'is_serial' => false,
            ],
            [
                'code' => 'P005',
                'name' => '馬達 DC12V',
                'spec' => '5W',
                'barcode' => '4710000005',
                'category_id' => 2,
                'unit_id' => 1,
                'cost' => 350,
                'price' => 600,
                'min_stock' => 5,
                'max_stock' => 50,
                'is_batch' => true,
                'is_serial' => true,
            ],
        ];

        foreach ($products as $product) {
            \App\Models\Product::create($product);
        }

        // 供應商關聯
        \App\Models\ProductSupplier::insert([
            ['product_id' => 1, 'supplier_id' => 1, 'purchase_price' => 0.4,  'is_default' => true, 'created_by' => 1, 'updated_by' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['product_id' => 2, 'supplier_id' => 1, 'purchase_price' => 1.2,  'is_default' => true, 'created_by' => 1, 'updated_by' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['product_id' => 3, 'supplier_id' => 2, 'purchase_price' => 40,   'is_default' => true, 'created_by' => 1, 'updated_by' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['product_id' => 4, 'supplier_id' => 3, 'purchase_price' => 20,   'is_default' => true, 'created_by' => 1, 'updated_by' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['product_id' => 5, 'supplier_id' => 2, 'purchase_price' => 300,  'is_default' => true, 'created_by' => 1, 'updated_by' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
