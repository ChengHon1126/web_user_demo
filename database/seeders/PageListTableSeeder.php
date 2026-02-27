<?php

namespace Database\Seeders;

use App\Models\PageList;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PageListTableSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            ['name' => '行政管理', 'path' => 'admin'  , 'created_at' => now(), 'created_by' => 'system', 'updated_by' => 'system'  ],
            ['name' => '客户管理', 'path' => 'client' , 'created_at' => now(), 'created_by' => 'system', 'updated_by' => 'system'  ],
            ['name' => '營業管理', 'path' => 'sales'  , 'created_at' => now(), 'created_by' => 'system', 'updated_by' => 'system'  ],
            ['name' => '生產管理', 'path' => 'plant'  , 'created_at' => now(), 'created_by' => 'system', 'updated_by' => 'system'  ],
            ['name' => '工務管理', 'path' => 'build'  , 'created_at' => now(), 'created_by' => 'system', 'updated_by' => 'system'  ],
            ['name' => '維保作業', 'path' => 'maint'  , 'created_at' => now(), 'created_by' => 'system', 'updated_by' => 'system'  ],
            ['name' => '維保品質', 'path' => 'quality', 'created_at' => now(), 'created_by' => 'system', 'updated_by' => 'system'  ],
            ['name' => '財務管理', 'path' => 'money'  , 'created_at' => now(), 'created_by' => 'system', 'updated_by' => 'system'  ],
            ['name' => '工廠品質', 'path' => 'qafab'  , 'created_at' => now(), 'created_by' => 'system', 'updated_by' => 'system'  ],
            ['name' => '營運月報', 'path' => 'report' , 'created_at' => now(), 'created_by' => 'system', 'updated_by' => 'system'  ],
            ['name' => '人力資源', 'path' => 'staff'  , 'created_at' => now(), 'created_by' => 'system', 'updated_by' => 'system'  ],
            ['name' => '採購庫存', 'path' => 'stock'  , 'created_at' => now(), 'created_by' => 'system', 'updated_by' => 'system'  ],
            ['name' => '戰情室',   'path' => 'war'    , 'created_at' => now(), 'created_by' => 'system', 'updated_by' => 'system'  ],
            ['name' => '外示系統', 'path' => 'show'   , 'created_at' => now(), 'created_by' => 'system', 'updated_by' => 'system'  ],
        ];

        foreach ($pages as $page) {
            PageList::create($page);
        }
    }
}
