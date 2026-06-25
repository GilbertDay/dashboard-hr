<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SystemSettingsSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('system_settings')->insert([
            'id'                           => Str::uuid()->toString(),
            'default_cv_threshold'         => 50.00,
            'default_psychotest_threshold' => 50.00,
            'default_technical_threshold'              => 50.00,
            'default_threshold_highly_recommended'     => 80.00,
            'default_cv_weight'                        => 40.00,
            'default_psychotest_weight'    => 30.00,
            'default_technical_weight'     => 30.00,
            'updated_at'                   => now(),
        ]);
    }
}
