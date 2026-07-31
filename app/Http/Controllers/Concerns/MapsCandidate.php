<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Application;
use App\Models\Position;

trait MapsCandidate
{
    private function mapCandidate(Application $app): array
    {
        $cvProfile  = $app->cvProfile;
        $screening  = $app->initialScreeningResult;
        $assessment = $app->assessmentResult;
        $final      = $app->activeFinalResult;
        $altPos     = $app->alternativePositions->first();

        $words    = explode(' ', $app->candidate->full_name);
        $initials = strtoupper(
            substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : '')
        );

        $cvScore  = (float) ($screening?->cv_match_score ?? 0);
        $category = match (true) {
            $cvScore >= 80 => 'Highly Recommended',
            $cvScore >= 60 => 'Recommended',
            default        => 'Not Recommended',
        };

        $stageMap = [
            'completed'     => 'Lolos ke asesmen',
            'final_scoring' => 'Lolos ke asesmen',
            'assessment'    => 'Lolos ke asesmen',
            'screening'     => 'Menunggu asesmen',
            'rejected'      => 'Tidak lolos',
        ];

        $finalCategoryMap = [
            'highly_recommended' => 'Highly Recommended',
            'recommended'        => 'Recommended',
            'not_recommended'    => 'Not Recommended',
        ];

        $structuredData = $cvProfile?->structured_data ?? [];

        return [
            'id'             => $app->id,
            'positionKey'    => $app->position->slug,
            'name'           => $app->candidate->full_name,
            'initials'       => $initials,
            'position'       => $app->position->name,
            'experience'     => (function () use ($cvProfile) {
                $wh = $cvProfile?->work_history;
                if (!$wh) return '';
                $arr = is_string($wh) ? json_decode($wh, true) : $wh;
                $first = $arr[0] ?? null;
                if (!$first) return '';
                return ($first['title'] ?? '') . ' - ' . ($first['company'] ?? '') . ' • ' . ($first['period'] ?? '');
            })(),
            'location'       => $structuredData['location'] ?? '',
            'education'      => (function () use ($cvProfile) {
                $eh = $cvProfile?->education_history;
                if (!$eh) return null;
                $arr = is_string($eh) ? json_decode($eh, true) : $eh;
                $first = $arr[0] ?? null;
                if (!$first) return null;
                $inst   = $first['institution'] ?? null;
                $degree = $first['degree'] ?? null;
                if (!$inst && !$degree) return null;
                return implode(' - ', array_filter([$inst, $degree]));
            })(),
            'cvScore'        => (int) $cvScore,
            'rank'           => $screening?->initial_rank,
            'category'       => $category,
            'reasoning'      => $screening?->ai_reasoning ?? '',
            'tags'           => $cvProfile?->skills ? explode(', ', $cvProfile->skills) : [],
            'stage'          => $stageMap[$app->stage_status] ?? 'Menunggu asesmen',
            'assessment'     => [
                'psikotes'   => $assessment ? (int) $assessment->psychotest_score : null,
                'disc'       => $assessment?->disc_type,
                'teknis'     => $assessment ? (int) $assessment->technical_score : null,
                'notes'      => $assessment?->hr_notes,
                'updatedAt'  => $assessment?->test_date,
            ],
            'finalScore'     => $final ? (int) $final->final_score : null,
            'finalRank'      => $final?->final_rank,
            'finalCategory'  => $final ? ($finalCategoryMap[$final->final_category] ?? null) : null,
            'finalReasoning' => $final?->ai_final_reasoning,
            'altPosition'    => $altPos?->position?->name,
            'altScore'       => $altPos ? (int) $altPos->similarity_score : null,
            'stageStatus'    => $app->stage_status,
            'evaluatedAt'    => $final?->evaluated_at ? \Carbon\Carbon::parse($final->evaluated_at) : null,
        ];
    }

    private function mapPosition(Position $pos): array
    {
        $weight = $pos->evaluationWeight;

        return [
            'key'            => $pos->slug,
            'title'          => $pos->name,
            'department'     => $pos->department,
            'applicants'     => $pos->applications->count(),
            'status'         => $pos->is_active ? 'Dibuka' : 'Ditutup',
            'weights'        => [
                'CV / Screening' => (int) ($weight?->cv_weight ?? 0),
                'Psikotes'       => (int) ($weight?->psychotest_weight ?? 0),
                'Tes Teknis'     => (int) ($weight?->technical_weight ?? 0),
            ],
            'skills'         => $pos->skills ?? [],
            'requirements'   => $pos->minimum_requirements
                ? explode("\n", $pos->minimum_requirements)
                : [],
            'jobDescription' => $pos->job_description
                ? explode("\n", $pos->job_description)
                : [],
        ];
    }

    private function loadApplications(array $withs = [], array $wheres = [])
    {
        $query = \App\Models\Application::with(array_merge([
            'candidate',
            'position',
            'cvProfile',
            'initialScreeningResult',
            'assessmentResult',
            'activeFinalResult',
            'alternativePositions.position',
        ], $withs));

        foreach ($wheres as $where) {
            $query = $where($query);
        }

        return $query->get();
    }

    private function loadPositions(): array
    {
        return \App\Models\Position::with(['evaluationWeight', 'applications'])->get()
            ->map(fn ($pos) => $this->mapPosition($pos))
            ->values()
            ->all();
    }
}
