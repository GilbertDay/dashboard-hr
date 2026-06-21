<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Urutan penting — tabel parent harus di-seed sebelum tabel child:
     *   1. system_settings (standalone)
     *   2. hr_users (standalone)
     *   3. positions + evaluation_weights
     *   4. candidates + applications + cv_profiles + screening + assessment + final + alt positions
     */
    public function run(): void
    {
        $this->call([
            SystemSettingsSeeder::class,
            HrUserSeeder::class,
            PositionSeeder::class,
            CandidateSeeder::class,
            PrivilegeSeeder::class,
        ]);
    }
}
