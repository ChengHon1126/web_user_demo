<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['code' => 'C001', 'name' => '電子零件', 'created_by' => 1, 'updated_by' => 1],
            ['code' => 'C002', 'name' => '機械零件', 'created_by' => 1, 'updated_by' => 1],
            ['code' => 'C003', 'name' => '包裝材料', 'created_by' => 1, 'updated_by' => 1],
        ];

        foreach ($categories as $category) {
            \App\Models\ProductCategory::create($category);
        }
    }
}
