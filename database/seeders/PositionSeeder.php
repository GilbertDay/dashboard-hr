<?php

namespace Database\Seeders;

use App\Support\SampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PositionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (SampleData::positions() as $pos) {
            $positionId = Str::uuid()->toString();

            DB::table('positions')->insert([
                'id'                   => $positionId,
                'slug'                 => $pos['key'],
                'name'                 => $pos['title'],
                'department'           => $pos['department'],
                'job_description'      => implode("\n", $pos['jobDescription']),
                'minimum_requirements' => implode("\n", $pos['requirements']),
                'skills'               => json_encode($pos['skills']),
                'is_active'            => true,
                'created_at'           => now(),
            ]);

            // Bobot evaluasi - semua 0 (belum dikonfigurasi oleh HR Admin)
            $weights = $pos['weights'];
            DB::table('evaluation_weights')->insert([
                'id'                       => Str::uuid()->toString(),
                'position_id'              => $positionId,
                'cv_weight'                => $weights['CV / Screening'] ?? null,
                'psychotest_weight'        => $weights['Psikotes'] ?? null,
                'technical_weight'         => $weights['Tes Teknis'] ?? null,
                'interview_weight'         => $weights['Wawancara'] ?? null,
                'cv_min_threshold'         => null,
                'psychotest_min_threshold' => null,
                'technical_min_threshold'  => null,
                'qdrant_point_id'          => null,
                'updated_at'               => now(),
            ]);
        }
    }
}
