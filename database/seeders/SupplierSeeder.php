<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = [
            ['code' => 'S001', 'name' => '台灣電子股份有限公司', 'contact' => '王大明', 'phone' => '02-12345678', 'email' => 'wang@tw-elec.com', 'created_by' => 1, 'updated_by' => 1],
            ['code' => 'S002', 'name' => '全球機械有限公司',     'contact' => '李小華', 'phone' => '04-87654321', 'email' => 'li@global-mech.com', 'created_by' => 1, 'updated_by' => 1],
            ['code' => 'S003', 'name' => '優質包材企業社',       'contact' => '陳美玲', 'phone' => '07-11223344', 'email' => 'chen@pack.com', 'created_by' => 1, 'updated_by' => 1],
        ];

        foreach ($suppliers as $supplier) {
            \App\Models\Supplier::create($supplier);
        }
    }
}
