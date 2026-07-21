<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class HrUserSeeder extends Seeder
{
    private array $users = [
        [
            'name'  => 'Admin HR',
            'email' => 'admin@citarasamendunia.com',
            'role'  => 'admin',
        ],
        [
            'name'  => 'Staff HR',
            'email' => 'hr@citarasamendunia.com',
            'role'  => 'hr_staff',
        ],
    ];

    public function run(): void
    {
        foreach ($this->users as $user) {
            DB::table('hr_users')->insert([
                'id'         => Str::uuid()->toString(),
                'name'       => $user['name'],
                'email'      => $user['email'],
                'password'   => Hash::make('password'),
                'role'       => $user['role'],
                'created_at' => now(),
            ]);
        }
    }
}
