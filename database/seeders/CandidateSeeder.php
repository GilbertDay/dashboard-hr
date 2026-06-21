<?php

namespace Database\Seeders;

use App\Support\SampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Seeder kandidat dan seluruh tabel turunan:
 *   candidates → applications → cv_profiles, initial_screening_results,
 *   assessment_results, final_results, alternative_positions
 *
 * Data diambil dari SampleData::candidates() dan SampleData::positions().
 */
class CandidateSeeder extends Seeder
{
    public function run(): void
    {
        // Lookup posisi berdasarkan slug → UUID
        $positionMap = DB::table('positions')
            ->pluck('id', 'slug')
            ->toArray();

        // Ambil HR user pertama (admin) untuk mengisi input_by_hr_id di assessment_results
        $hrAdminId = DB::table('hr_users')
            ->where('role', 'admin')
            ->value('id');

        foreach (SampleData::candidates() as $c) {
            // ─── 1. candidates ──────────────────────────────────────────
            $candidateId = Str::uuid()->toString();
            $email = Str::slug($c['name'], '.') . '@gmail.com';

            DB::table('candidates')->insert([
                'id'                 => $candidateId,
                'full_name'          => $c['name'],
                'email'              => $email,
                'phone'              => '08' . rand(1000000000, 9999999999),
                'social_media_links' => null,
                'created_at'         => now()->subDays(rand(10, 30)),
            ]);

            // ─── 2. applications ────────────────────────────────────────
            $applicationId = Str::uuid()->toString();
            $positionId    = $positionMap[$c['positionKey']] ?? null;

            // Tentukan stage_status berdasarkan stage di SampleData
            $stageStatus = match ($c['stage']) {
                'Lolos ke asesmen' => $c['finalScore'] !== null ? 'final_scoring' : 'assessment',
                'Menunggu asesmen' => 'screening',
                'Tidak lolos'      => 'rejected',
                default            => 'screening',
            };

            // Jika sudah ada final score & final category, anggap selesai
            if ($c['finalScore'] !== null && $c['finalCategory'] !== null) {
                $stageStatus = 'completed';
            }

            DB::table('applications')->insert([
                'id'            => $applicationId,
                'candidate_id'  => $candidateId,
                'position_id'   => $positionId,
                'cv_file_path'  => 'cv/' . Str::slug($c['name']) . '.pdf',
                'stage_status'  => $stageStatus,
                'applied_at'    => now()->subDays(rand(5, 20)),
            ]);

            // ─── 3. cv_profiles ─────────────────────────────────────────
            DB::table('cv_profiles')->insert([
                'id'                => Str::uuid()->toString(),
                'application_id'   => $applicationId,
                'structured_data'  => json_encode([
                    'name'       => $c['name'],
                    'education'  => $c['education'],
                    'experience' => $c['experience'],
                    'location'   => $c['location'],
                    'tags'       => $c['tags'],
                ]),
                'education_history' => $c['education'],
                'work_history'      => $c['experience'],
                'skills'            => implode(', ', $c['tags']),
                'processed_at'      => now()->subDays(rand(3, 15)),
            ]);

            // ─── 4. initial_screening_results ───────────────────────────
            DB::table('initial_screening_results')->insert([
                'id'                => Str::uuid()->toString(),
                'application_id'   => $applicationId,
                'cv_match_score'   => $c['cvScore'],
                'initial_rank'     => $c['rank'],
                'ai_reasoning'     => $c['reasoning'],
                'retrieval_context' => json_encode([
                    'documents_used' => [
                        'Job Description — ' . $c['position'],
                        'Standar Kompetensi — ' . $c['position'],
                        'Persyaratan Minimum — ' . $c['position'],
                    ],
                    'similarity_scores' => [0.92, 0.87, 0.85],
                ]),
                'evaluated_at' => now()->subDays(rand(2, 10)),
            ]);

            // ─── 5. assessment_results (hanya jika ada skor asesmen) ────
            $assessment = $c['assessment'];
            $hasAssessment = $assessment['psikotes'] !== null
                          || $assessment['teknis'] !== null
                          || $assessment['wawancara'] !== null;

            if ($hasAssessment) {
                DB::table('assessment_results')->insert([
                    'id'               => Str::uuid()->toString(),
                    'application_id'   => $applicationId,
                    'input_by_hr_id'   => $hrAdminId,
                    'psychotest_score' => $assessment['psikotes'],
                    'technical_score'  => $assessment['teknis'],
                    'interview_score'  => $assessment['wawancara'],
                    'hr_notes'         => null,
                    'test_date'        => now()->subDays(rand(1, 5)),
                ]);
            }

            // ─── 6. final_results (hanya jika ada skor akhir) ───────────
            if ($c['finalScore'] !== null) {
                $categoryKey = match ($c['finalCategory']) {
                    'Highly Recommended' => 'highly_recommended',
                    'Recommended'        => 'recommended',
                    'Not Recommended'    => 'not_recommended',
                    default              => 'not_recommended',
                };

                DB::table('final_results')->insert([
                    'id'                        => Str::uuid()->toString(),
                    'application_id'            => $applicationId,
                    'final_score'               => $c['finalScore'],
                    'final_rank'                => $c['finalRank'],
                    'system_category'           => $categoryKey,
                    'final_category'            => $categoryKey,
                    'threshold_failed'          => false,
                    'failed_components'         => null,
                    'ai_final_reasoning'        => $c['finalReasoning'] ?? 'Belum ada reasoning final.',
                    'component_score_breakdown' => json_encode([
                        'cv'        => ['score' => $c['cvScore'], 'weight' => 40, 'weighted' => round($c['cvScore'] * 0.4, 2)],
                        'psikotes'  => ['score' => $assessment['psikotes'] ?? 0, 'weight' => 20, 'weighted' => round(($assessment['psikotes'] ?? 0) * 0.2, 2)],
                        'teknis'    => ['score' => $assessment['teknis'] ?? 0, 'weight' => 20, 'weighted' => round(($assessment['teknis'] ?? 0) * 0.2, 2)],
                        'wawancara' => ['score' => $assessment['wawancara'] ?? 0, 'weight' => 20, 'weighted' => round(($assessment['wawancara'] ?? 0) * 0.2, 2)],
                    ]),
                    'is_overridden'         => false,
                    'overridden_by_hr_id'   => null,
                    'override_reason'       => null,
                    'evaluated_at'          => now()->subDays(rand(0, 3)),
                    'overridden_at'         => null,
                ]);
            }
            // Kandidat tanpa finalScore tapi punya finalReasoning (Not Recommended yang tidak ikut asesmen)
            elseif ($c['finalReasoning'] !== null && $c['category'] === 'Not Recommended') {
                $categoryKey = 'not_recommended';

                DB::table('final_results')->insert([
                    'id'                        => Str::uuid()->toString(),
                    'application_id'            => $applicationId,
                    'final_score'               => $c['cvScore'], // fallback ke cvScore
                    'final_rank'                => $c['rank'],
                    'system_category'           => $categoryKey,
                    'final_category'            => $categoryKey,
                    'threshold_failed'          => true,
                    'failed_components'         => json_encode(['cv_match' => ['skor' => $c['cvScore'], 'threshold' => 60]]),
                    'ai_final_reasoning'        => $c['finalReasoning'],
                    'component_score_breakdown' => json_encode([
                        'cv' => ['score' => $c['cvScore'], 'weight' => 100, 'weighted' => $c['cvScore']],
                    ]),
                    'is_overridden'         => false,
                    'overridden_by_hr_id'   => null,
                    'override_reason'       => null,
                    'evaluated_at'          => now()->subDays(rand(0, 3)),
                    'overridden_at'         => null,
                ]);
            }

            // ─── 7. alternative_positions (jika ada rekomendasi posisi alternatif) ──
            if ($c['altPosition'] !== null && $c['altScore'] !== null) {
                // Cari posisi alternatif berdasarkan nama
                $altPosId = DB::table('positions')
                    ->where('name', $c['altPosition'])
                    ->value('id');

                // Jika posisi alternatif tidak ditemukan di tabel, cari slug yang cocok
                if (! $altPosId) {
                    $altSlug = Str::slug($c['altPosition']);
                    $altPosId = DB::table('positions')
                        ->where('slug', 'like', "%{$altSlug}%")
                        ->value('id');
                }

                // Jika masih tidak ada, pilih posisi pertama yang bukan posisi kandidat
                if (! $altPosId) {
                    $altPosId = DB::table('positions')
                        ->where('id', '!=', $positionId)
                        ->value('id');
                }

                if ($altPosId) {
                    DB::table('alternative_positions')->insert([
                        'id'                      => Str::uuid()->toString(),
                        'application_id'          => $applicationId,
                        'position_id'             => $altPosId,
                        'similarity_score'        => $c['altScore'],
                        'recommendation_reason'   => "Profil kandidat {$c['name']} menunjukkan kesesuaian dengan posisi {$c['altPosition']} berdasarkan analisis kecocokan kompetensi dan pengalaman.",
                    ]);
                }
            }
        }
    }
}
