<?php

namespace Database\Seeders;

use App\Support\SampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class HrUserSeeder extends Seeder
{
    public function run(): void
    {
        foreach (SampleData::users() as $user) {
            DB::table('hr_users')->insert([
                'id'         => Str::uuid()->toString(),
                'name'       => $user['name'],
                'email'      => $user['email'],
                'password'   => Hash::make('password'),
                'role'       => $user['role'] === 'HR Admin' ? 'admin' : 'hr_staff',
                'created_at' => now(),
            ]);
        }
    }
}
