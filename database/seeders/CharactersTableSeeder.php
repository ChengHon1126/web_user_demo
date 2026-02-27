<?php

namespace Database\Seeders;

use App\Models\Characters;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CharactersTableSeeder extends Seeder
{
    public function run(): void
    {
        $file = database_path('seeders/data/role_t8.csv');
        $rows = array_map('str_getcsv', file($file));
        $header = array_map('trim', array_shift($rows));

        foreach ($rows as $row) {
            $data = array_combine($header, $row);

            Characters::updateOrCreate(
                [
                    'name'        => $data['role_name'] ?? '',
                    'created_at'  => now(),
                    'created_by'  => 'system',
                    'updated_by'  => 'system',
                ]
            );
        }
    }
}
