<?php

namespace Database\Seeders;

use App\Models\User; 
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsersTableSeeder extends Seeder
{
    public function run(): void
    {
        $file = database_path('seeders/data/account.csv');
        $rows = array_map('str_getcsv', file($file));
        $header = array_map('trim', array_shift($rows));

        foreach ($rows as $row) {
            $data = array_combine($header, $row);

            User::updateOrCreate(
                ['account_id' => $data['accountid']],
                [
                    'password'    => Hash::make($data['pwd'] ?? 'default123'),
                    'name'        => $data['name'] ?? '',
                    'tel'         => $data['tel'] ?? null,
                    'email'       => $data['email'] ?? null,
                    'depart_t8'   => $data['depart_t8'] ?? null,
                    'role_t8'     => $data['role_t8'] ?? null,
                    'manager_t8'  => $data['manager_t8'] ?? null, 
                ]
            );
        }
    }
}